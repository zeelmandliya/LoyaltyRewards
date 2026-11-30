<?php require __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['customer_id'])) redirect('/redeem.php');
page_header('Welcome'); $b = base_url(); ?>
<section class="hero">
  <div>
    <h1>Every box you open earns you something.</h1>
    <p class="lead">Find the code printed inside your box, enter it online and collect points toward free products, merchandise and vouchers.</p>
    <p><a class="btn big" href="<?= $b ?>/register.php">Join free</a> <a class="btn ghost big" href="<?= $b ?>/login.php">I have an account</a></p>
  </div>
  <div class="boxart" aria-hidden="true">
    <div class="lid"><span>Inside the lid</span><b>K7QM-4WXP-9TNB</b></div>
    <div class="badge">+10 pts</div>
  </div>
</section>
<section class="steps">
  <div class="card"><span class="n">1</span><h3>Open a box</h3><p>Every box carries its own single-use code.</p></div>
  <div class="card"><span class="n">2</span><h3>Enter the code</h3><p>Log in and type it in. Points land instantly.</p></div>
  <div class="card"><span class="n">3</span><h3>Claim rewards</h3><p>Spend points on products, merchandise and discounts.</p></div>
</section>
<?php page_footer();
