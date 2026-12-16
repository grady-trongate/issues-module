<h1><?= out($headline) ?></h1>
<div class="card">
    <div class="card-heading">
        <?= out($headline) ?>
    </div>
    <div class="card-body">
        <p><?= out($message) ?></p>
        <div class="text-center">
            <?= anchor($back_url, $back_label, array('class' => 'button alt')) ?>
        </div>
    </div>
</div>
