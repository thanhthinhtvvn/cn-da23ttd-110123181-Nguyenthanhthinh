-- Back up the existing database before running this one-time migration.
-- Check all three result counts below first; they must be 0 before adding the foreign keys.

SELECT COUNT(*) AS orphan_survey_review_answers
FROM survey_answers sa
LEFT JOIN reviews r ON r.id = sa.review_id
WHERE r.id IS NULL;

SELECT COUNT(*) AS orphan_survey_question_answers
FROM survey_answers sa
LEFT JOIN survey_questions q ON q.id = sa.question_id
WHERE q.id IS NULL;

SELECT COUNT(*) AS orphan_registration_assignments
FROM visit_registrations vr
LEFT JOIN admins a ON a.id = vr.assigned_admin_id
WHERE vr.assigned_admin_id IS NOT NULL
  AND a.id IS NULL;

-- Only continue if all orphan counts above are 0.
ALTER TABLE `survey_answers`
  ADD CONSTRAINT `fk_survey_answers_review`
    FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_survey_answers_question`
    FOREIGN KEY (`question_id`) REFERENCES `survey_questions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `visit_registrations`
  ADD CONSTRAINT `fk_visit_registrations_assigned_admin`
    FOREIGN KEY (`assigned_admin_id`) REFERENCES `admins` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE;
