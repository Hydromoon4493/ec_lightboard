ALTER TABLE lightboard_state
MODIFY COLUMN current_mode
    ENUM('normal', 'scheduled', 'blackout')
    NOT NULL DEFAULT 'normal';

ALTER TABLE display_jobs
MODIFY COLUMN job_type
    ENUM('normal', 'scheduled', 'restore', 'blackout')
    NOT NULL DEFAULT 'normal';

-- These need to be run for the black from 11PM to 7AM to work
-- DON'T RUN UNTIL AFTER THE 12/10 PRESENTATION
