<h1><?= out($headline) ?></h1>
<?= flashdata() ?>
<div class="card">
    <div class="card-heading">
        Issue Details
    </div>
    <div class="card-body">
        <div class="text-right mb-3">
            <?= anchor($back_url, 'Back', array('class' => 'button alt')) ?>
            <?= anchor(BASE_URL.'issues/create/'.$update_id, 'Edit', array('class' => 'button')) ?>
            <?= anchor('issues/delete_conf/'.$update_id, 'Delete',  array('class' => 'button danger')) ?>
        </div>
        <div class="detail-grid">
            <div class="detail-row">
                <div class="detail-label">Issue Headline</div>
                <div class="detail-value"><?= out($issue_headline) ?></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Resolved</div>
                <div class="detail-value"><?= out($resolved) ?></div>
            </div>
            <?php if (!empty($author_user_id)): ?>
            <div class="detail-row">
                <div class="detail-label">Posted By</div>
                <div class="detail-value"><?= out($author_name) ?> <span class="detail-muted">(user #<?= (int) $author_user_id ?>)</span></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-heading">Comments</div>
    <div class="card-body">
        <div class="text-right mb-3">
            <?= anchor('issues/create_comment/'.$update_id, 'Add Comment', ['class' => 'button']) ?>
        </div>
        <?php if (empty($comments)): ?>
            <p class="comment-empty">No comments have been posted for this issue yet.</p>
        <?php else: ?>
            <div class="comment-list">
                <?php foreach ($comments as $comment): ?>
                    <div class="comment-row">
                        <div class="comment-meta">
                            <div class="comment-byline">
                                <span class="comment-avatar" style="background-color: <?= out($comment->author_colour) ?>"><?= out($comment->author_initials) ?></span>
                                <div class="comment-byline-text">
                                    <span class="comment-author-name"><?= out($comment->author_name) ?></span>
                                    <span class="comment-timestamps">
                                        <span class="comment-date"><?= date('jS F Y \a\t g:iA', (int) $comment->date_created) ?></span>
                                        <?php if ((int) $comment->last_updated > 0): ?>
                                            <span class="comment-updated">Updated <?= date('jS F Y \a\t g:iA', (int) $comment->last_updated) ?></span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                            <?= anchor('issues-issue_comments/edit/'.(int) $comment->id, 'Edit', ['class' => 'comment-link']) ?>
                        </div>
                        <div class="comment-body"><?= nl2br(out($comment->comment_body)) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
