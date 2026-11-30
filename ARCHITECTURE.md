# Architecture

## Tech stack and reasons
| Choice | Reason |
|---|---|
| **PHP 8, no framework** | Already runs on the XAMPP install; easy for a factory owner to host cheaply; small enough to read and explain in full |
| **MySQL (InnoDB)** | Needs real transactions and row locks (`SELECT … FOR UPDATE`) so one code can never be redeemed twice, even by simultaneous requests |
| **PDO prepared statements** | Prevents SQL injection |
| **Server-rendered HTML + small CSS file** | No build step, no JS dependency to attack or maintain |
| **PHP sessions + `password_hash` (bcrypt)** | Standard, safe defaults; session ID regenerated on login |
| **HMAC-SHA256 with a server secret** | Stored code hashes are useless without the pepper |
| **All rules in `CodeService`** | Business logic is separated from pages so it can be tested from the command line |

## System overview
```mermaid
flowchart LR
  Owner[Factory owner] -->|login| Admin[Admin pages]
  Admin -->|generate batch| Svc[CodeService]
  Svc -->|plaintext codes ONCE| CSV[(CSV for printing)]
  Svc -->|HMAC hashes only| DB[(MySQL)]
  CSV --> Box[Codes printed inside boxes]
  Box --> Cust[Customer]
  Cust -->|enter code| Site[Customer pages]
  Site --> Svc
  Svc <--> DB
  Admin -->|dashboard, claims, fraud log| DB
```

## Redemption flow (fraud checks)
```mermaid
flowchart TD
  A[Customer submits code] --> B{Locked out? 5 fails / 15 min by user or IP}
  B -- yes --> X1[Reject + log 'blocked']
  B -- no --> C{Format valid?}
  C -- no --> X2[Reject + log 'invalid']
  C -- yes --> D[BEGIN; lock row WHERE hash = HMAC code FOR UPDATE]
  D --> E{Found?}
  E -- no --> X2
  E -- yes --> F{Already redeemed?}
  F -- yes --> X3[Reject + log reused_self / reused_other]
  F -- no --> G{Voided or expired?}
  G -- yes --> X4[Reject + log voided / expired]
  G -- no --> H[Mark redeemed, add points, write ledger; COMMIT]
  H --> OK[Success + log]
```

## Data model
```mermaid
erDiagram
  PRODUCTS ||--o{ BATCHES : "has"
  BATCHES ||--o{ CODES : "contains"
  CUSTOMERS ||--o{ CODES : "redeems"
  CUSTOMERS ||--o{ POINTS_LEDGER : "earns/spends"
  CUSTOMERS ||--o{ REWARD_CLAIMS : "makes"
  REWARDS ||--o{ REWARD_CLAIMS : "claimed as"
  CUSTOMERS ||--o{ ATTEMPTS : "logged"
  PRODUCTS { int id PK  string name  int points_value }
  BATCHES { int id PK  int product_id FK  string label  int quantity  date expires_at  enum status }
  CODES { int id PK  int batch_id FK  char64 code_hash UK  char4 code_hint  enum status  int redeemed_by FK  datetime redeemed_at }
  CUSTOMERS { int id PK  string email UK  string password_hash  int points_balance  bool blocked }
  POINTS_LEDGER { int id PK  int customer_id FK  int delta  enum reason  int ref_id }
  REWARDS { int id PK  string name  int points_cost  int stock  bool active }
  REWARD_CLAIMS { int id PK  int customer_id FK  int reward_id FK  int points_spent  enum status }
  ATTEMPTS { int id PK  int customer_id  string ip  string code_hint  enum result }
  ADMINS { int id PK  string email UK  string password_hash }
```

## Key design decisions
1. **Hash codes, don't store them.** A DB leak does not leak redeemable codes.
2. **Row lock + transaction for redemption.** Two people submitting the same code at the same millisecond: the second waits, then sees `redeemed`.
3. **Ledger table.** `points_balance` is a cache; `points_ledger` is the audit trail. Tests check they agree.
4. **Log every attempt, including failures.** This feeds both the lockout and the owner's fraud log.
5. **Refunds on rejected claims** are written to the ledger rather than silently editing balances.
6. **CSRF tokens** on every POST form; output escaped with `htmlspecialchars`.
