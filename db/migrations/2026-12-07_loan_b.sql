-- Loan B — a second, separate loan book
-- Branch: feat/loan-b
-- Run against the application database (default: ripon_ent). Safe to re-run.
--
-- Loan B runs on the same code as the Loan module (protected/modules/loan,
-- registered a second time as module id `loanb`). It only needs its own two
-- tables and its own permissions.

-- 1) Tables — identical structure to loan_persons / loan_transactions.
CREATE TABLE IF NOT EXISTS loan_b_persons (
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

CREATE TABLE IF NOT EXISTS loan_b_transactions (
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
    CONSTRAINT loan_b_transactions_ibfk_1 FOREIGN KEY (person_id) REFERENCES loan_b_persons (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2) Permissions (Rights). Mirrors the Loan.* / Report.LoanLedger* items.
--    Assign them to roles from Rights > Permissions, same as the Loan ones.
INSERT IGNORE INTO AuthItem (name, type, description, bizrule, data) VALUES
    ('Loanb.LoanPersons.*',                     1, NULL, NULL, 'N;'),
    ('Loanb.LoanPersons.Admin',                 0, NULL, NULL, 'N;'),
    ('Loanb.LoanPersons.Create',                0, NULL, NULL, 'N;'),
    ('Loanb.LoanPersons.Delete',                0, NULL, NULL, 'N;'),
    ('Loanb.LoanPersons.Update',                0, NULL, NULL, 'N;'),
    ('Loanb.LoanPersons.View',                  0, NULL, NULL, 'N;'),
    ('Loanb.LoanTransactions.*',                1, NULL, NULL, 'N;'),
    ('Loanb.LoanTransactions.Admin',            0, NULL, NULL, 'N;'),
    ('Loanb.LoanTransactions.Create',           0, NULL, NULL, 'N;'),
    ('Loanb.LoanTransactions.Delete',           0, NULL, NULL, 'N;'),
    ('Loanb.LoanTransactions.GetPersonBalance', 0, NULL, NULL, 'N;'),
    ('Loanb.LoanTransactions.Index',            0, NULL, NULL, 'N;'),
    ('Loanb.LoanTransactions.Update',           0, NULL, NULL, 'N;'),
    ('Loanb.LoanTransactions.View',             0, NULL, NULL, 'N;'),
    ('Report.LoanBLedger',                      0, NULL, NULL, 'N;'),
    ('Report.LoanBLedgerView',                  0, NULL, NULL, 'N;');
