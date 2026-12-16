<?php
/**
 * Issues Controller
 *
 * Manages issue records with full CRUD operations.
 */
class Issues extends Trongate {

    private int $default_limit = 20;
    private array $per_page_options = [10, 20, 50, 100];

    /** Resolved agent for this request: null = no token, false = invalid. */
    private object|false|null $request_agent = null;
    private bool $request_agent_checked = false;
    
    /**
     * Default entry point - redirects to manage page
     *
     * @return void
     */
    public function index(): void {
        redirect('issues/manage');
    }

    /**
     * Display paginated list of issues.
     *
     * Shows records in a table with pagination controls. Includes
     * dropdown for selecting number of records per page.
     *
     * @return void
     */
    public function manage(): void {
        $this->require_access();

        $search_query = $_GET['search_query'] ?? '';
        $search_column = $_GET['search_column'] ?? '';

        // Validate column against known searchable columns.
        $allowed_columns = $this->model->get_searchable_columns();
        if ($search_column !== '' && !in_array($search_column, $allowed_columns, true)) {
            $search_column = '';
        }

        $search_active = ($search_query !== '');

        if ($search_active) {
            $total_rows = $this->model->count_search_results($search_query, $search_column);
        } else {
            $total_rows = $this->model->count_all();
        }
        
        $limit = $this->get_limit();
        $offset = $this->get_offset();

        if ($search_active) {
            $rows = $this->model->search_records($search_query, $search_column, $limit, $offset);
        } else {
            $rows = $this->model->fetch_records($limit, $offset);
        }
        $rows = $this->model->prepare_records_for_display($rows);

        $data = [
            'rows' => $rows,
            'pagination_data' => $this->get_pagination_data($total_rows, $limit, $search_query, $search_column),
            'view_module' => 'issues',
            'view_file' => 'manage',
            'per_page_options' => $this->per_page_options,
            'selected_per_page' => $this->get_selected_per_page()
        ];

        $data['search_query'] = $search_query;
        $data['search_column'] = $search_column;
        $data['search_active'] = $search_active;
        $this->templates->admin($data);
    }

    /**
     * Display form for creating or editing a issue.
     *
     * Shows form with appropriate headline and action URL.
     * Automatically repopulates form with submitted data on validation errors.
     *
     * @return void
     */
    public function create(): void {
        $this->trongate_security->make_sure_allowed();

        $update_id = segment(3, 'int');

        if ((REQUEST_TYPE === 'GET') && ($update_id > 0)) {
            $data = $this->model->get_data_from_db($update_id);
        } else {
            $data = $this->model->get_data_from_post();
        }

        // Add view-specific data
        $data['headline'] = ($update_id > 0) ? 'Update Issue Record' : 'Create New Issue Record';
        $data['show_comment_field'] = ($update_id === 0);
        $data['comment_body'] = ($update_id === 0) ? $this->model->get_comment_body_from_post() : '';
        $data['cancel_url'] = ($update_id > 0) ? 'issues/show/'.$update_id : 'issues/manage';
        $data['form_location'] = 'issues/submit/'.$update_id;
        $data['view_module'] = 'issues';
        $data['view_file'] = 'create';
        $this->templates->admin($data);
    }

    /**
     * Handle form submission for creating/updating issues.
     *
     * Validates input, converts checkbox data, and saves to database.
     * Includes automatic CSRF validation and proper checkbox conversion.
     *
     * @return void
     */
    public function submit(): void {
        $admin_token = $this->trongate_security->make_sure_allowed();

        $submit = post('submit', true);
        $update_id = segment(3, 'int');

        if ($submit === 'Submit') {
            $this->validation->set_rules('issue_headline', 'issue headline', 'required|min_length[2]|max_length[255]');

            // An opening comment is only captured when creating a new issue.
            if ($update_id === 0) {
                $this->validation->set_rules('comment_body', 'comment body', 'required|min_length[2]');
            }

            if ($this->validation->run()) {
                $data = $this->model->get_data_from_post();

                if ($update_id > 0) {
                    $this->model->update_record($update_id, $data);
                    $flash_msg = 'Issue updated successfully';
                    $finish_url = 'issues/show/'.$update_id;
                } else {
                    // The signed-in user's trongate_user_id is the sole source
                    // of issue authorship — never a form field.
                    $author = $this->resolve_admin_author($admin_token);
                    $data['author_user_id'] = $author['author_user_id'];
                    $data['author_name'] = $author['author_name'];

                    $issue_id = $this->model->create_new_record($data);

                    // Every new issue gets an opening comment in the same request.
                    Modules::run('issues-issue_comments/create_for_issue', [
                        'issue_id' => $issue_id,
                        'comment_body' => $this->model->get_comment_body_from_post(),
                        'author_user_id' => $author['author_user_id'],
                        'author_name' => $author['author_name']
                    ]);

                    $flash_msg = 'Issue created successfully';
                    $finish_url = 'issues/manage';
                }

                set_flashdata($flash_msg);
                redirect($finish_url);
            } else {
                $this->create();
            }
        } else {
            redirect('issues/manage');
        }
    }

    /**
     * Display the form for adding a comment to an existing issue.
     *
     * Renders a single textarea plus Cancel/Submit controls. The parent
     * issue is resolved first so a bad id gets the standard not-found page
     * rather than an orphaned comment form.
     *
     * @return void
     */
    public function create_comment(): void {
        $this->require_access();

        $issue_id = segment(3, 'int');

        if ($issue_id === 0) {
            redirect('issues/manage');
        }

        $issue = $this->model->find_by_id($issue_id);

        if ($issue === false) {
            $this->not_found();
            return;
        }

        $data = [
            'headline' => 'Add Comment',
            'issue_id' => $issue_id,
            'issue_headline' => $issue->issue_headline,
            'comment_body' => $this->model->get_comment_body_from_post(),
            'cancel_url' => 'issues/show/'.$issue_id,
            'form_location' => 'issues/submit_comment/'.$issue_id,
            'view_module' => 'issues',
            'view_file' => 'create_comment'
        ];

        $this->templates->admin($data);
    }

    /**
     * Handle submission of a comment for an existing issue.
     *
     * Validates the textarea, creates the comment via the issue_comments
     * module (which owns that table), then returns to the issue's show page.
     * Validation failures re-render the form with the submitted text intact.
     *
     * @return void
     */
    public function submit_comment(): void {
        $issue_id = segment(3, 'int');

        if ($issue_id === 0) {
            redirect('issues/manage');
        }

        $agent = $this->get_request_agent();
        $admin_token = null;

        if ($agent === false) {
            http_response_code(403);
            die('Invalid or inactive agent token');
        } elseif ($agent === null) {
            $admin_token = $this->trongate_security->make_sure_allowed();
        }

        $submit = post('submit', true);

        // Browser posts carry the submit button; agent API posts do not.
        if (($agent === null) && ($submit !== 'Submit')) {
            redirect('issues/show/'.$issue_id);
        }

        if ($this->model->find_by_id($issue_id) === false) {
            $this->not_found();
            return;
        }

        if ($agent !== null) {
            // Token-authenticated agent: the token replaces CSRF and the
            // admin session, so validate the body directly.
            $comment_body = trim((string) post('comment_body'));

            if (mb_strlen($comment_body) < 2) {
                http_response_code(422);
                die('comment_body must be at least 2 characters');
            }

            $author = [
                'author_user_id' => (int) $agent->trongate_user_id,
                'author_name' => (string) $agent->display_name
            ];
        } else {
            $this->validation->set_rules('comment_body', 'comment body', 'required|min_length[2]');

            if (!$this->validation->run()) {
                $this->create_comment();
                return;
            }

            $comment_body = trim((string) post('comment_body'));
            $author = $this->resolve_admin_author($admin_token);
        }

        $comment_id = Modules::run('issues-issue_comments/create_for_issue', [
            'issue_id' => $issue_id,
            'comment_body' => $comment_body,
            'author_user_id' => $author['author_user_id'],
            'author_name' => $author['author_name']
        ]);

        if ($comment_id > 0) {
            set_flashdata('Comment added successfully');
        } else {
            set_flashdata('Unable to add the comment');
        }

        redirect('issues/show/'.$issue_id);
    }

    /**
     * Display detailed view of a single issue.
     *
     * Shows all details with edit/delete options.
     * Automatically handles missing records with 404 page.
     *
     * @return void
     */
    public function show(): void {
        $this->require_access();

        $update_id = segment(3, 'int');

        if ($update_id === 0) {
            redirect('issues/manage');
        }

        // Fetch record and prepare for display.
        $data = $this->model->get_data_from_db($update_id, true);

        if ($data === false) {
            $this->not_found();
            return;
        }

        // Add additional view data
        $data['update_id'] = $update_id;
        $data['headline'] = 'Issue Details';
        $data['comments'] = Modules::run('issues-issue_comments/fetch_for_issue', ['issue_id' => $update_id]);
        $data['back_url'] = $this->get_back_url();
        $data['view_module'] = 'issues';
        $data['view_file'] = 'show';
        $this->templates->admin($data);
    }

    /**
     * Display confirmation page before deleting a issue.
     *
     * Shows confirmation dialog with details to prevent accidental deletion.
     *
     * @return void
     */
    public function delete_conf(): void {
        $this->trongate_security->make_sure_allowed();

        $update_id = segment(3, 'int');

        if ($update_id === 0) {
            $this->not_found();
            return;
        }

        $data = $this->model->get_data_for_edit($update_id);

        if ($data === false) {
            $this->not_found();
            return;
        }

        $data['update_id'] = $update_id;
        $data['headline'] = 'Delete Issue Record';
        $data['cancel_url'] = 'issues/show/'.$update_id;
        $data['form_location'] = 'issues/submit_delete/'.$update_id;
        $data['view_module'] = 'issues';
        $data['view_file'] = 'delete_conf';
        $this->templates->admin($data);
    }

    /**
     * Handle issue deletion after confirmation.
     *
     * Verifies confirmation and deletes record from database.
     * Includes safety checks to prevent unauthorized deletion.
     *
     * @return void
     */
    public function submit_delete(): void {
        $this->trongate_security->make_sure_allowed();

        if (!$this->validation->run()) {
            redirect('issues/manage');
            return;
        }

        $submit = post('submit', true);

        if ($submit === 'Yes - Delete Now') {
            $update_id = segment(3, 'int');

            if ($update_id === 0) {
                redirect('issues/manage');
                return;
            }

            $record = $this->model->find_by_id($update_id);

            if ($record === false) {
                redirect('issues/manage');
                return;
            }

            // Delete the issue's comments first, then the issue itself.
            $this->delete_issue_comments($update_id);
            $this->model->delete_record($update_id);

            set_flashdata('The record was successfully deleted');
            redirect('issues/manage');
        } else {
            redirect('issues/manage');
        }
    }

    /**
     * Set number of records per page for pagination.
     *
     * Stores user preference in session for consistent pagination across requests.
     *
     * @return void
     */
    public function set_per_page(): void {
        $this->trongate_security->make_sure_allowed();

        $selected_index = segment(3, 'int');

        if (!isset($this->per_page_options[$selected_index])) {
            $selected_index = 1;
        }

        $_SESSION['selected_per_page'] = $selected_index;
        redirect('issues/manage');
    }

    /**
     * Generate pagination configuration data.
     *
     * @param int    $total_rows    Total number of records
     * @param int    $limit         Number of records per page
     * @param string $search_query  The search query string
     * @param string $search_column The column being searched
     * @return array Pagination configuration for template
     */
    private function get_pagination_data(int $total_rows, int $limit, string $search_query = '', string $search_column = ''): array {
        $pagination_query = '';
        if ($search_query !== '' && $search_column !== '') {
            $pagination_query = 'search_query=' . urlencode($search_query) . '&search_column=' . urlencode($search_column);
        }

        return [
            'total_rows' => $total_rows,
            'limit' => $limit,
            'pagination_root' => 'issues/manage',
            'pagination_query' => $pagination_query,
            'record_name_plural' => 'issues',
            'include_showing_statement' => true
        ];
    }

    /**
     * Determine appropriate back URL for navigation.
     *
     * Uses previous URL if it was the manage page, otherwise defaults to manage.
     *
     * @return string URL for back button
     */
    private function get_back_url(): string {
        $previous_url = previous_url();
        if ($previous_url !== '' && strpos($previous_url, BASE_URL . 'issues/manage') === 0) {
            return $previous_url;
        }
        return BASE_URL . 'issues/manage';
    }

    /**
     * Display 404-style not found page for missing issues.
     *
     * Shows user-friendly error message with navigation back.
     *
     * @return void
     */
    private function not_found(): void {
        $data = [
            'headline' => 'Issue Not Found',
            'message' => 'The issue you\'re looking for doesn\'t exist or has been deleted.',
            'back_url' => $this->get_back_url(),
            'back_label' => 'Go Back',
            'view_module' => 'issues',
            'view_file' => 'not_found'
        ];
        $this->templates->admin($data);
    }

    /**
     * Get selected per-page index from session.
     *
     * @return int Index of selected per-page option
     */
    private function get_selected_per_page(): int {
        return $_SESSION['selected_per_page'] ?? 1;
    }

    /**
     * Get current pagination limit from session.
     *
     * @return int Number of records to display per page
     */
    private function get_limit(): int {
        if (isset($_SESSION['selected_per_page'])) {
            return $this->per_page_options[$_SESSION['selected_per_page']];
        }
        return $this->default_limit;
    }

    /**
     * Calculate pagination offset based on page number.
     *
     * @return int Database offset for current page
     */
    private function get_offset(): int {
        $page_num = segment(3, 'int');
        return ($page_num > 1) ? ($page_num - 1) * $this->get_limit() : 0;
    }

    /**
     * Handle search form submission for filtering issues.
     *
     * Preprocesses text parameters and triggers custom query filtering.
     *
     * @return void
     */
    public function submit_search(): void {
        $this->trongate_security->make_sure_allowed();

        $search_query = post('search_query', true);
        $search_column = post('search_column', true);

        // Validate column against known searchable columns.
        $allowed_columns = $this->model->get_searchable_columns();
        if ($search_column !== '' && !in_array($search_column, $allowed_columns, true)) {
            $search_column = '';
        }

        // Preprocess the query
        $search_query = trim($search_query);
        $search_query = preg_replace('/\s+/', ' ', $search_query);

        // Validate minimum 2 character length
        if (strlen($search_query) < 2) {
            set_flashdata('Search query must be at least 2 characters');
            redirect('issues/manage');
        }

        redirect('issues/manage?search_query=' . urlencode($search_query) . '&search_column=' . urlencode($search_column));
    }

    /**
     * Display the search modal form for filtering issues.
     *
     * Renders a form with a search input and a dropdown of searchable columns.
     *
     * @return void
     */
    public function search_modal(): void {
        $this->trongate_security->make_sure_allowed();

        $data['view_module'] = 'issues';
        $data['view_file'] = 'search_modal';
        $this->view('search_modal', $data);
    }



    /**
     * Delete every comment that belongs to an issue.
     *
     * Delegates to the issue_comments module (single owner of its own
     * table) so deleting an issue also removes its comments instead of
     * leaving them orphaned with issue_id = 0.
     *
     * @param int $update_id The issue being deleted.
     * @return void
     */
    private function delete_issue_comments(int $update_id): void {
        Modules::run('issues-issue_comments/delete_by_issue_id', [
            'issue_id' => $update_id
        ]);
    }

    /**
     * Get the agent token supplied with this request, if any.
     *
     * Accepts an X-Agent-Token header (curl/API) or an agent_token POST
     * field (simple form clients). The token itself is never logged.
     *
     * @return string Trimmed token, or '' when none was supplied.
     */
    private function get_request_agent_token(): string {
        $token = $_SERVER['HTTP_X_AGENT_TOKEN'] ?? '';

        if ($token === '') {
            $token = post('agent_token');
        }

        return trim((string) $token);
    }

    /**
     * Resolve the agent for this request, caching the lookup.
     *
     * @return object|false|null Agent row, false for an invalid/inactive
     *                           token, or null when no token was supplied.
     */
    private function get_request_agent(): object|false|null {
        if ($this->request_agent_checked === true) {
            return $this->request_agent;
        }

        $this->request_agent_checked = true;
        $token = $this->get_request_agent_token();

        if ($token === '') {
            $this->request_agent = null;
            return $this->request_agent;
        }

        $this->request_agent = Modules::run('issues-issue_comments/get_agent_by_token', [
            'token' => $token
        ]);

        return $this->request_agent;
    }

    /**
     * Allow either a valid agent token or a signed-in administrator.
     *
     * An invalid token is rejected outright rather than falling back to the
     * admin session — otherwise a bad token could silently post as the
     * signed-in administrator.
     *
     * @return void
     */
    private function require_access(): void {
        $agent = $this->get_request_agent();

        if ($agent === false) {
            http_response_code(403);
            die('Invalid or inactive agent token');
        }

        if ($agent === null) {
            $this->trongate_security->make_sure_allowed();
        }
    }

    /**
     * Resolve the author for a browser (admin-session) request.
     *
     * Identity comes exclusively from the signed-in user's trongate_user_id.
     * The display name is looked up from the matching trongate_administrators
     * record; the browser is never trusted to say who it is.
     *
     * @param string|null $token Valid admin token from make_sure_allowed().
     * @return array{author_user_id:int|null,author_name:string}
     */
    private function resolve_admin_author(?string $token): array {
        $user_id = 0;

        if (($token !== null) && ($token !== '')) {
            $user_id = (int) $this->trongate_tokens->get_user_id($token);
        }

        return $this->model->get_author_identity($user_id);
    }
}
