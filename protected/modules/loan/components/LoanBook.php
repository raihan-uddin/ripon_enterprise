<?php

/**
 * LoanBook — registry of the separate loan books served by the loan module.
 *
 * The loan module is registered more than once in protected/config/main.php
 * (ids `loan` and `srloan`). Every instance runs the same controllers, models
 * and views; the only things that differ per book are the two tables it reads,
 * its labels and its routes. Those live here.
 *
 * The module id is the book id, so Rights permissions come out naturally as
 * `Loan.LoanPersons.Admin` / `Srloan.LoanPersons.Admin`.
 *
 * To add another book: add an entry below, register the module id in
 * config/main.php, create the two tables and add the permissions
 * (see db/migrations/2026-12-07_sr_loan.sql).
 */
class LoanBook
{
    const DEFAULT_BOOK = 'loan';

    private static $_books = array(
        'loan' => array(
            'label'        => 'Loan',
            'persons'      => 'loan_persons',
            'transactions' => 'loan_transactions',
            'ledgerRoute'  => '/report/loanLedger',
        ),
        'srloan' => array(
            'label'        => 'SR Loan',
            'persons'      => 'sr_loan_persons',
            'transactions' => 'sr_loan_transactions',
            'ledgerRoute'  => '/report/srLoanLedger',
        ),
    );

    private static $_current = self::DEFAULT_BOOK;

    /**
     * Switches the book used by LoanPersons / LoanTransactions for the rest of the request.
     */
    public static function activate($id)
    {
        if (!isset(self::$_books[$id])) {
            throw new CException("Unknown loan book: $id");
        }
        if ($id === self::$_current) {
            return;
        }
        self::$_current = $id;

        // ActiveRecord caches table metadata per class; drop it so the models
        // pick up the new book's tables.
        foreach (array('LoanPersons', 'LoanTransactions') as $class) {
            if (class_exists($class, false)) {
                CActiveRecord::model($class)->refreshMetaData();
            }
        }
    }

    public static function exists($id)
    {
        return isset(self::$_books[$id]);
    }

    /** @return string current book / module id, e.g. "loan" or "srloan" */
    public static function id()
    {
        return self::$_current;
    }

    /** @return string display name, e.g. "Loan" or "SR Loan" */
    public static function label()
    {
        return self::$_books[self::$_current]['label'];
    }

    public static function personsTable()
    {
        return self::$_books[self::$_current]['persons'];
    }

    public static function transactionsTable()
    {
        return self::$_books[self::$_current]['transactions'];
    }

    /**
     * Route inside the current book's module, e.g. route('loanPersons/create')
     * gives "/srloan/loanPersons/create" when SR Loan is active.
     */
    public static function route($path)
    {
        return '/' . self::$_current . '/' . ltrim($path, '/');
    }

    /**
     * Whether the current user may run a controller action in the current book,
     * e.g. can('LoanPersons', 'Create'). Mirrors RightsFilter: the controller
     * wildcard ("Srloan.LoanPersons.*") or the specific action item grants access.
     */
    public static function can($controller, $action)
    {
        $user = Yii::app()->user;
        $item = ucfirst(self::$_current) . '.' . $controller;
        return $user->checkAccess($item . '.*') || $user->checkAccess($item . '.' . $action);
    }

    /** @return string route of the current book's person ledger report */
    public static function ledgerRoute()
    {
        return self::$_books[self::$_current]['ledgerRoute'];
    }
}
