<?php
// Optional: the app seeds itself on first page load. Run manually with: php database/seed.php
require __DIR__ . '/../includes/bootstrap.php';
seed_defaults(db());
echo "Done. Admin login: " . env('ADMIN_EMAIL', 'owner@example.com') . "\n";
