<h1><?= out($headline) ?></h1>
<?= validation_errors() ?>
<div class="card">
    <div class="card-heading">
        Add Comment
    </div>
    <div class="card-body">
        <p class="comment-issue-ref">Issue: <strong><?= out($issue_headline) ?></strong></p>
        <?php
        echo form_open($form_location);

        echo form_label('Comment Body');
        $comment_body_attr = [
            'placeholder' => 'Enter your comment',
            'required'    => true,
            'minlength'   => 2,
            'rows'        => 6
        ];
        echo form_textarea('comment_body', $comment_body ?? '', $comment_body_attr);

        echo '<div class="text-center">';
        echo anchor($cancel_url, 'Cancel', ['class' => 'button alt']);
        echo form_submit('submit', 'Submit');
        echo '</div>';

        echo form_close();
        ?>
    </div>
</div>
