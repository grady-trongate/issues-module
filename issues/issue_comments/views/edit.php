<h1><?= out($headline) ?></h1>
<?= validation_errors() ?>
<div class="card">
    <div class="card-heading">
        Edit Comment
    </div>
    <div class="card-body">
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
        ?>
        <div class="comment-edit-actions">
            <button type="submit" name="submit" value="Delete" class="danger" formnovalidate
                    formaction="<?= BASE_URL.$delete_url ?>"
                    onclick="return confirm('Delete this comment? This cannot be undone.');">Delete</button>
            <span class="comment-edit-spacer"></span>
            <?= anchor($cancel_url, 'Cancel', ['class' => 'button alt']) ?>
            <button type="submit" name="submit" value="Submit">Submit</button>
        </div>
        <?php
        echo form_close();
        ?>
    </div>
</div>
