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

    /**
     * bcrypt hash of the password asked for before deleting a loan person or
     * transaction (both books). To change it:
     *     php -r 'echo password_hash("NEW", PASSWORD_BCRYPT), "\n";'
     */
    const DELETE_PASSWORD_HASH = '$2y$12$sGf6ReMzOrpWYxGxEe4wW.DldFAbhSi7jOJYy.Pj0PcQkiVO7Q7Ra';

    /**
     * Stops the request (HTTP 422) unless the POST carries the delete password.
     */
    public static function requireDeletePassword()
    {
        $given = isset($_POST['delete_password']) ? (string)$_POST['delete_password'] : '';
        if ($given === '' || !password_verify($given, self::DELETE_PASSWORD_HASH)) {
            throw new CHttpException(422, 'Wrong password. Nothing was deleted.');
        }
    }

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
        return self::canIn(self::$_current, $controller, $action);
    }

    /** @return string[] all book ids, e.g. array('loan', 'srloan') */
    public static function ids()
    {
        return array_keys(self::$_books);
    }

    /**
     * A setting of any book, not just the current one
     * ('label', 'persons', 'transactions', 'ledgerRoute').
     */
    public static function of($id, $key)
    {
        if (!isset(self::$_books[$id][$key])) {
            throw new CException("Unknown loan book setting: $id.$key");
        }
        return self::$_books[$id][$key];
    }

    /** Like can(), but for any book, e.g. canIn('srloan', 'LoanTransactions', 'Create'). */
    public static function canIn($id, $controller, $action)
    {
        $user = Yii::app()->user;
        $item = ucfirst($id) . '.' . $controller;
        return $user->checkAccess($item . '.*') || $user->checkAccess($item . '.' . $action);
    }

    /** @return string route of the current book's person ledger report */
    public static function ledgerRoute()
    {
        return self::$_books[self::$_current]['ledgerRoute'];
    }
}
