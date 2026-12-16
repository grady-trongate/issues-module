<h1><?= out($headline) ?></h1>
<?= validation_errors() ?>
<div class="card">
    <div class="card-heading">
        Issue Details
    </div>
    <div class="card-body">
        <?php
        echo form_open($form_location);

        echo form_label('Issue Headline');
        $issue_headline_attr = [
            'placeholder' => 'Enter Issue Headline',
            'autocomplete' => 'off',
            'required'  => true,
            'minlength' => 2,
            'maxlength' => 255
        ];
        echo form_input('issue_headline', $issue_headline, $issue_headline_attr);

        // 'Resolved' only makes sense once an existing issue is being edited.
        // When creating a new issue (comment field shown), hide it entirely.
        if (empty($show_comment_field)) {
            echo '<label>';
            echo form_checkbox('resolved', 1, $resolved);
            echo ' Resolved';
            echo '</label>';
        }

        if (!empty($show_comment_field)) {
            echo form_label('Comment Body');
            $comment_body_attr = [
                'placeholder' => 'Enter a comment for this issue',
                'required'    => true,
                'minlength'   => 2,
                'rows'        => 6
            ];
            echo form_textarea('comment_body', $comment_body ?? '', $comment_body_attr);
        }

        echo '<div class="text-center">';
        echo anchor($cancel_url, 'Cancel', ['class' => 'button alt']);
        echo form_submit('submit', 'Submit');
        echo '</div>';
        
        echo form_close();
        ?>
    </div>
</div>
