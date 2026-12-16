<?php
/**
 * Issue_comments Controller
 *
 * Single owner of the issue_comments and issue_agents tables.
 *
 * There is no standalone CRUD screen here. Comments are created, read,
 * edited and deleted from an issue's show page (the issues module), and
 * agents identify themselves with a token rather than a login.
 *
 * The public methods that are not URL endpoints (create_for_issue,
 * get_agent_by_token, fetch_for_issue, delete_by_issue_id) are called by
 * the issues module via Modules::run() and are guarded with block_url(),
 * so they cannot be hit directly over the web.
 */
class Issue_comments extends Trongate {

    /**
     * Default entry point - sends the visitor to the issues list.
     *
     * @return void
     */
    public function index(): void {
        redirect('issues/manage');
    }

    /**
     * Display the edit form for a single comment, scoped to its parent issue.
     *
     * The form carries no issue dropdown: a comment stays on the issue it
     * was posted to. Both Cancel and the post-save redirect lead back to
     * the parent issue's show page.
     *
     * @return void
     */
    public function edit(): void {
        $this->trongate_security->make_sure_allowed();

        $update_id = segment(3, 'int');

        if ($update_id === 0) {
            redirect('issues/manage');
        }

        $record = $this->model->find_by_id($update_id);

        if ($record === false) {
            $this->not_found();
            return;
        }

        // Repopulate with the submitted text when validation sent us back here.
        $comment_body = (REQUEST_TYPE === 'POST') ? post('comment_body') : $record->comment_body;

        $data = [
            'headline' => 'Edit Comment',
            'update_id' => $update_id,
            'issue_id' => (int) $record->issue_id,
            'comment_body' => $comment_body,
            'cancel_url' => 'issues/show/'.(int) $record->issue_id,
            'form_location' => 'issues-issue_comments/submit_edit/'.$update_id,
            'delete_url' => 'issues-issue_comments/delete_for_issue/'.$update_id,
            'view_module' => 'issues/issue_comments',
            'view_file' => 'edit'
        ];

        $this->templates->admin($data);
    }

    /**
     * Handle submission of the comment edit form.
     *
     * Updates only the comment body (the model stamps last_updated), then
     * returns to the parent issue's show page. Validation failures
     * re-render the form with the submitted text intact.
     *
     * @return void
     */
    public function submit_edit(): void {
        $this->trongate_security->make_sure_allowed();

        $update_id = segment(3, 'int');

        if ($update_id === 0) {
            redirect('issues/manage');
        }

        $record = $this->model->find_by_id($update_id);

        if ($record === false) {
            $this->not_found();
            return;
        }

        $submit = post('submit', true);

        if ($submit !== 'Submit') {
            redirect('issues/show/'.(int) $record->issue_id);
        }

        $this->validation->set_rules('comment_body', 'comment body', 'required|min_length[2]');

        if ($this->validation->run()) {
            $this->model->update_record($update_id, [
                'comment_body' => trim(post('comment_body'))
            ]);

            set_flashdata('Comment updated successfully');
            redirect('issues/show/'.(int) $record->issue_id);
        } else {
            $this->edit();
        }
    }

    /**
     * Delete a comment from its issue-scoped edit page.
     *
     * Accepts POST only (the Delete button posts to this endpoint) and then
     * returns the user to the parent issue's show page.
     *
     * @return void
     */
    public function delete_for_issue(): void {
        $this->trongate_security->make_sure_allowed();

        $update_id = segment(3, 'int');

        if ($update_id === 0) {
            redirect('issues/manage');
        }

        $record = $this->model->find_by_id($update_id);

        if ($record === false) {
            $this->not_found();
            return;
        }

        if (!$this->validation->run()) {
            redirect('issues/show/'.(int) $record->issue_id);
            return;
        }

        $submit = post('submit', true);

        if ($submit !== 'Delete') {
            redirect('issues/show/'.(int) $record->issue_id);
        }

        $this->model->delete_record($update_id);

        set_flashdata('Comment deleted successfully');
        redirect('issues/show/'.(int) $record->issue_id);
    }

    /**
     * Create an opening comment for a newly created issue, or add a comment
     * to an existing issue.
     *
     * Called via Modules::run() from the issues module. Returns the new
     * comment id, or 0 when the payload is not usable.
     *
     * @param array $params ['issue_id' => int, 'comment_body' => string,
     *                       'author_user_id' => int, 'author_name' => string]
     * @return int Newly created issue comment id (0 on failure).
     */
    public function create_for_issue(array $params = []): int {
        block_url('issues-issue_comments/create_for_issue');

        $issue_id = (int) ($params['issue_id'] ?? 0);
        $comment_body = trim((string) ($params['comment_body'] ?? ''));
        $author_user_id = (int) ($params['author_user_id'] ?? 0);
        $author_name = trim((string) ($params['author_name'] ?? ''));

        if (($issue_id < 1) || ($comment_body === '')) {
            return 0;
        }

        if ($author_name === '') {
            $author_name = 'Unknown';
        }

        return $this->model->create_new_record([
            'issue_id' => $issue_id,
            'comment_body' => $comment_body,
            'author_user_id' => ($author_user_id > 0) ? $author_user_id : null,
            'author_name' => $author_name,
            'date_created' => time()
        ]);
    }

    /**
     * Resolve an agent identity from a posting token.
     *
     * Internal endpoint (public + block_url() + Modules::run only). The
     * issues module calls this before deciding whether a request may skip
     * the admin-panel check; the issue_comments module remains the single
     * owner of the issue_agents table.
     *
     * @param array $params ['token' => string]
     * @return object|false Agent row or false for an unknown/inactive token.
     */
    public function get_agent_by_token(array $params = []): object|false {
        block_url('issues-issue_comments/get_agent_by_token');

        return $this->model->get_agent_by_token((string) ($params['token'] ?? ''));
    }

    /**
     * Fetch every comment for an issue, oldest first.
     *
     * Called via Modules::run() from the issues module's show page — an
     * internal endpoint (public + block_url() + Modules::run only), so a
     * direct URL hit is rejected (403) by the framework before this
     * method body runs. The issue_comments module stays the single owner
     * of queries against its own table.
     *
     * @param array $params ['issue_id' => int]
     * @return array<object> Comments ordered oldest first, [] when none.
     */
    public function fetch_for_issue(array $params = []): array {
        block_url('issues-issue_comments/fetch_for_issue');

        $issue_id = (int) ($params['issue_id'] ?? 0);

        return $this->model->fetch_for_issue($issue_id);
    }

    /**
     * Delete every comment belonging to an issue.
     *
     * Internal endpoint (public + block_url() + Modules::run only) called
     * by the issues module when an issue is deleted, so comments are
     * removed with their parent rather than left orphaned.
     *
     * @param array $params ['issue_id' => int]
     * @return int Number of comments deleted.
     */
    public function delete_by_issue_id(array $params = []): int {
        block_url('issues-issue_comments/delete_by_issue_id');

        return $this->model->delete_by_issue_id((int) ($params['issue_id'] ?? 0));
    }

    /**
     * Determine appropriate back URL for the not-found page.
     *
     * @return string URL of the issues list.
     */
    private function get_back_url(): string {
        return BASE_URL.'issues/manage';
    }

    /**
     * Display 404-style not found page for a missing comment.
     *
     * @return void
     */
    private function not_found(): void {
        $data = [
            'headline' => 'Issue Comment Not Found',
            'message' => 'The issue comment you\'re looking for doesn\'t exist or has been deleted.',
            'back_url' => $this->get_back_url(),
            'back_label' => 'Go Back',
            'view_module' => 'issues/issue_comments',
            'view_file' => 'not_found'
        ];
        $this->templates->admin($data);
    }
}
