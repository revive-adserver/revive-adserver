<?php

require_once MAX_PATH . '/lib/OA/Upgrade/Migration.php';

class Migration_630 extends Migration
{
    public function __construct()
    {
        $this->aTaskList_constructive[] = 'beforeAddTable__login_attempts';
        $this->aTaskList_constructive[] = 'afterAddTable__login_attempts';
        $this->aTaskList_constructive[] = 'beforeAddTable__login_blocks';
        $this->aTaskList_constructive[] = 'afterAddTable__login_blocks';
    }

    public function beforeAddTable__login_attempts()
    {
        return $this->beforeAddTable('login_attempts');
    }

    public function afterAddTable__login_attempts()
    {
        return $this->afterAddTable('login_attempts');
    }

    public function beforeAddTable__login_blocks()
    {
        return $this->beforeAddTable('login_blocks');
    }

    public function afterAddTable__login_blocks()
    {
        return $this->afterAddTable('login_blocks');
    }
}
