<?php 
defined('BASEPATH') OR exit('No direct script access allowed');

class Db_check extends CI_Controller {
    public function index(){
        $tables = $this->db->list_tables();
        echo '<pre>Connected to: ' . $this->db->database . "\n";
        print_r($tables);
        echo 'Categories: ' . $this->db->count_all('categories');
    }
}
