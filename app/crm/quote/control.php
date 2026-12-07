<?php
class quote extends control
{
    public function index()
    {
        $this->locate(inlink('browse'));
    }

    public function browse($status = '', $orderBy = 'id_desc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->app->loadClass('pager', $static = true);
        $pager = new pager($recTotal, $recPerPage, $pageID);

        $this->view->title  = $this->lang->quote->browse;
        $this->view->quotes = $this->quote->getList($status, $orderBy, $pager);
        $this->view->pager  = $pager;
        $this->view->orderBy = $orderBy;
        $this->view->status = $status;
        $this->display();
    }

    public function create()
    {
        if($_POST)
        {
            $this->loadModel('common', 'sys')->checkPrivByCustomer($this->post->customer, 'edit');
            $quoteID = $this->quote->create();
            if(dao::isError()) $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('quote', $quoteID, 'Created');
            $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => inlink('browse')));
        }

        $this->view->title     = $this->lang->quote->create;
        $this->view->customers = $this->loadModel('customer')->getPairs();
        $this->view->products  = $this->loadModel('product')->getPairs();
        $this->display();
    }

    public function edit($quoteID)
    {
        $quote = $this->quote->getByID($quoteID);
        if(!$quote) $this->send(array('result' => 'fail', 'message' => $this->lang->fail));
        $this->loadModel('common', 'sys')->checkPrivByCustomer($quote->customer, 'edit');

        if($_POST)
        {
            $changes = $this->quote->update($quoteID);
            if(dao::isError()) $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('quote', $quoteID, 'Edited');
            $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => inlink('browse')));
        }

        $this->view->title     = $this->lang->quote->edit;
        $this->view->quote     = $this->quote->getByID($quoteID);
        $this->view->customers = $this->loadModel('customer')->getPairs();
        $this->view->products  = $this->loadModel('product')->getPairs();
        $this->display();
    }

    public function view($quoteID)
    {
        $quote = $this->quote->getByID($quoteID);
        if(!$quote) $this->send(array('result' => 'fail', 'message' => $this->lang->fail));
        $this->loadModel('common', 'sys')->checkPrivByCustomer($quote->customer);

        $this->view->title = $this->lang->quote->view;
        $this->view->quote = $quote;
        $this->display();
    }

    public function sendQuote($quoteID)
    {
        $quote = $this->quote->getByID($quoteID);
        if(!$quote) $this->send(array('result' => 'fail', 'message' => $this->lang->fail));
        $this->loadModel('common', 'sys')->checkPrivByCustomer($quote->customer, 'edit');

        $this->quote->sendQuote($quoteID);
        if(dao::isError()) $this->send(array('result' => 'fail', 'message' => dao::getError()));
        $this->send(array('result' => 'success', 'locate' => inlink('browse')));
    }

    public function accept($quoteID)
    {
        $quote = $this->quote->getByID($quoteID);
        if(!$quote) $this->send(array('result' => 'fail', 'message' => $this->lang->fail));
        $this->loadModel('common', 'sys')->checkPrivByCustomer($quote->customer, 'edit');

        $this->quote->accept($quoteID);
        if(dao::isError()) $this->send(array('result' => 'fail', 'message' => dao::getError()));
        $this->send(array('result' => 'success', 'locate' => inlink('browse')));
    }

    public function reject($quoteID)
    {
        $quote = $this->quote->getByID($quoteID);
        if(!$quote) $this->send(array('result' => 'fail', 'message' => $this->lang->fail));
        $this->loadModel('common', 'sys')->checkPrivByCustomer($quote->customer, 'edit');

        $this->quote->reject($quoteID);
        if(dao::isError()) $this->send(array('result' => 'fail', 'message' => dao::getError()));
        $this->send(array('result' => 'success', 'locate' => inlink('browse')));
    }

    public function delete($quoteID)
    {
        $quote = $this->quote->getByID($quoteID);
        if(!$quote) $this->send(array('result' => 'fail', 'message' => $this->lang->fail));
        $this->loadModel('common', 'sys')->checkPrivByCustomer($quote->customer, 'edit');

        $this->quote->delete(TABLE_QUOTE, $quoteID);
        $this->dao->delete()->from(TABLE_QUOTEITEM)->where('quote')->eq($quoteID)->exec();
        if(dao::isError()) $this->send(array('result' => 'fail', 'message' => dao::getError()));
        $this->send(array('result' => 'success', 'locate' => inlink('browse')));
    }
}
