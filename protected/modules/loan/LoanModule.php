<?php

class LoanModule extends CWebModule
{
	public function init()
	{
		// this method is called when the module is being created
		// you may place code here to customize the module or the application

		// import the module-level models and components
		// Absolute aliases: this module is registered under more than one id
		// (see LoanBook), so the "loan" path alias is not always defined.
		$this->setImport(array(
			'application.modules.loan.models.*',
			'application.modules.loan.components.*',
		));

		// The module id selects the loan book (tables, labels, routes).
		LoanBook::activate($this->getId());
	}

	public function beforeControllerAction($controller, $action)
	{
		if(parent::beforeControllerAction($controller, $action))
		{
			// this method is called before any module controller action is performed
			// you may place customized code here
			return true;
		}
		else
			return false;
	}
}
