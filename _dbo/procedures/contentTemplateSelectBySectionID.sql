DELIMITER ;;
CREATE OR REPLACE PROCEDURE `contentTemplateSelectBySectionID`(
    IN p_id INT UNSIGNED
)
BEGIN

    SELECT t.`id`,
           t.`name`,
           t.`path`,
           t.`location`,
           t.`container_id`,
           t.`wildcard`
    FROM `content_template` t
    WHERE (t.`site_section_id` = p_id)
    ORDER BY t.`id`;

END ;;
DELIMITER ;
