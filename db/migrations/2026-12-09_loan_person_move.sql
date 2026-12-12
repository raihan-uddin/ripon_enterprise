-- Loan person move: move a person's entire history to another person.
-- Branch: feat/loan-person-move
-- No schema change; only the new Rights permission, one per loan book.
-- Assign them to roles from Rights > Permissions. Safe to re-run.
INSERT IGNORE INTO AuthItem (name, type, description, bizrule, data) VALUES
    ('Loan.LoanPersons.Move',   0, NULL, NULL, 'N;'),
    ('Srloan.LoanPersons.Move', 0, NULL, NULL, 'N;');
