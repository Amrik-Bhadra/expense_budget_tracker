<?php defined('BASEPATH') or exit('No direct script access allowed');

class Categories extends Secure_Controller
{
    protected $active_menu = 'categories';
    protected $post_only = ['store', 'update', 'toggle', 'delete'];

    public function __construct()
    {
        parent::__construct();
        $this->load->model('category_model');
        $this->form_validation->set_error_delimiters('', '');
    }

    public function index()
    {
        $search = trim((string) $this->input->get('q'));
        $status = (string) $this->input->get('status');

        $this->render('categories/index', [
            'title'      => 'Categories',
            'categories' => $this->category_model->get_all($search, $status),
            'search'     => $search,
            'status'     => $status,
            'scripts'    => ['assets/js/categories.js', 'assets/js/import.js'],
        ]);
    }

    public function store()
    {
        $this->_set_rules(0);

        if ($this->form_validation->run() === FALSE) {
            return $this->_json(['status' => 'error', 'errors' => ['name' => form_error('name')]], 422);
        }

        $name = trim($this->input->post('name'));

        if (!$this->category_model->create($name)) {
            return $this->_json(['status' => 'error', 'message' => 'Could not save the category. Please try again.'], 500);
        }

        $this->session->set_flashdata('success', 'Category "' . $name . '" created.');
        return $this->_json(['status' => 'ok']);
    }

    public function update($id)
    {
        $category = $this->category_model->find($id);
        if (!$category) {
            return $this->_json(['status' => 'error', 'message' => 'Category not found.'], 404);
        }

        $this->_set_rules($id);

        if ($this->form_validation->run() === FALSE) {
            return $this->_json(['status' => 'error', 'errors' => ['name' => form_error('name')]], 422);
        }

        $name      = trim($this->input->post('name'));
        $is_active = $this->input->post('is_active') ? 1 : 0;

        if (!$this->category_model->update($id, $name, $is_active)) {
            return $this->_json(['status' => 'error', 'message' => 'Could not update the category. Please try again.'], 500);
        }

        $this->session->set_flashdata('success', 'Category "' . $name . '" updated.');
        return $this->_json(['status' => 'ok']);
    }

    public function toggle($id)
    {
        $category = $this->category_model->find($id);
        if (!$category) {
            show_404();
        }

        $new = $category->is_active ? 0 : 1;
        $this->category_model->set_active($id, $new);

        $this->session->set_flashdata('success', 'Category "' . $category->name . '" ' . ($new ? 'activated.' : 'deactivated.'));
        redirect('categories');
    }

    public function delete($id)
    {
        $category = $this->category_model->find($id);
        if (!$category) {
            show_404();
        }

        if ($this->category_model->expense_count($id) > 0) {
            $this->session->set_flashdata('error', 'Cannot delete "' . $category->name . '" because it has expenses. Deactivate it instead.');
            redirect('categories');
        }

        if ($this->category_model->delete($id)) {
            $this->session->set_flashdata('success', 'Category "' . $category->name . '" deleted.');
        } else {
            $this->session->set_flashdata('error', 'Could not delete the category. Please try again.');
        }
        redirect('categories');
    }

    private function _set_rules($id)
    {
        $this->form_validation->set_rules(
            'name',
            'Name',
            'trim|required|min_length[2]|max_length[100]|callback__name_available[' . (int) $id . ']'
        );
        $this->form_validation->set_message('_name_available', 'A category with this name already exists.');
    }

    public function _name_available($name, $id)
    {
        return !$this->category_model->name_exists(trim($name), (int) $id);
    }
}
