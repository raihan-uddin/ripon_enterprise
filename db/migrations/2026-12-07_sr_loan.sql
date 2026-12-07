-- SR Loan — a second, separate loan book
-- Branch: feat/loan-b
-- Run against the application database (default: ripon_ent). Safe to re-run.
--
-- SR Loan runs on the same code as the Loan module (protected/modules/loan,
-- registered a second time as module id `srloan`). It only needs its own two
-- tables and its own permissions.

-- 1) Tables — identical structure to loan_persons / loan_transactions.
CREATE TABLE IF NOT EXISTS sr_loan_persons (
    id         INT NOT NULL AUTO_INCREMENT,
    name       VARCHAR(150) NOT NULL,
    phone      VARCHAR(50)  DEFAULT NULL,
    email      VARCHAR(100) DEFAULT NULL,
    address    TEXT,
    note       TEXT,
    status     TINYINT DEFAULT '1',
    created_at DATETIME DEFAULT NULL,
    created_by INT DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sr_loan_transactions (
    id               INT NOT NULL AUTO_INCREMENT,
    person_id        INT NOT NULL,
    transaction_type ENUM('lend','borrow') NOT NULL,
    amount           DECIMAL(12,2) NOT NULL,
    transaction_date DATE NOT NULL,
    note             TEXT,
    created_at       DATETIME DEFAULT NULL,
    created_by       INT DEFAULT NULL,
    PRIMARY KEY (id),
    KEY person_id (person_id),
    CONSTRAINT sr_loan_transactions_ibfk_1 FOREIGN KEY (person_id) REFERENCES sr_loan_persons (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2) Permissions (Rights). Mirrors the Loan.* / Report.LoanLedger* items.
--    Assign them to roles from Rights > Permissions, same as the Loan ones.
INSERT IGNORE INTO AuthItem (name, type, description, bizrule, data) VALUES
    ('Srloan.LoanPersons.*',                     1, NULL, NULL, 'N;'),
    ('Srloan.LoanPersons.Admin',                 0, NULL, NULL, 'N;'),
    ('Srloan.LoanPersons.Create',                0, NULL, NULL, 'N;'),
    ('Srloan.LoanPersons.Delete',                0, NULL, NULL, 'N;'),
    ('Srloan.LoanPersons.Update',                0, NULL, NULL, 'N;'),
    ('Srloan.LoanPersons.View',                  0, NULL, NULL, 'N;'),
    ('Srloan.LoanTransactions.*',                1, NULL, NULL, 'N;'),
    ('Srloan.LoanTransactions.Admin',            0, NULL, NULL, 'N;'),
    ('Srloan.LoanTransactions.Create',           0, NULL, NULL, 'N;'),
    ('Srloan.LoanTransactions.Delete',           0, NULL, NULL, 'N;'),
    ('Srloan.LoanTransactions.GetPersonBalance', 0, NULL, NULL, 'N;'),
    ('Srloan.LoanTransactions.Index',            0, NULL, NULL, 'N;'),
    ('Srloan.LoanTransactions.Update',           0, NULL, NULL, 'N;'),
    ('Srloan.LoanTransactions.View',             0, NULL, NULL, 'N;'),
    ('Report.SrLoanLedger',                      0, NULL, NULL, 'N;'),
    ('Report.SrLoanLedgerView',                  0, NULL, NULL, 'N;');
