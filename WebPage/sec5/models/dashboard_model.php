<?php
class DashboardModel {

    // จำนวนรวม: กีฬา / ประเภทกีฬา / รายการแข่งขัน
    public static function getSummary() {
        require("../connection_connect.php");
        $sql = "SELECT
                    (SELECT COUNT(*) FROM sports)        AS total_sports,
                    (SELECT COUNT(*) FROM sportcategory) AS total_categories,
                    (SELECT COUNT(*) FROM stages)        AS total_stages";
        $result  = $conn->query($sql);
        $summary = $result->fetch_assoc();
        require("../connection_close.php");
        return $summary;
    }

    /**
     * รายการแข่งขันทั้งหมดในรูปแบบ กีฬา > ประเภท > รายการแข่งขัน (join ครบ 3 ตาราง)
     * ถ้าใส่ $keyword จะค้นหาจากชื่อกีฬา / ชื่อประเภท / ชื่อรายการแข่งขัน
     *
     * คืนค่า:
     * [ sport_id => [ id, name, image_path, stage_total,
     *                 categories => [ category_id => [ id, name, stages => [ ... ] ] ] ] ]
     */
    public static function getCompetitionTree($keyword = '') {
        require("../connection_connect.php");

        $sql = "SELECT s.id   AS sport_id,
                       s.name AS sport_name,
                       s.image_path,
                       sc.id   AS category_id,
                       sc.name AS category_name,
                       st.id   AS stage_id,
                       st.name AS stage_name,
                       st.start_date,
                       st.end_date,
                       st.count_team
                FROM sports s
                LEFT JOIN sportcategory sc ON sc.sport_id = s.id
                LEFT JOIN stages st        ON st.sport_category_id = sc.id";

        $keyword = trim($keyword);
        $like = null;
        if ($keyword !== '') {
            // REPLACE(...) ทำให้พิมพ์ "single male" (เว้นวรรค) ค้นเจอชื่อประเภท single_male ได้
            $sql .= " WHERE s.name LIKE ?
                         OR sc.name LIKE ?
                         OR REPLACE(sc.name, '_', ' ') LIKE ?
                         OR st.name LIKE ?";
            $like = '%' . addcslashes($keyword, '%_\\') . '%';
        }

        $sql .= " ORDER BY s.name ASC, sc.id ASC, st.start_date ASC, st.id ASC";

        $stmt = $conn->prepare($sql);
        if ($like !== null) {
            $stmt->bind_param("ssss", $like, $like, $like, $like);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        require("../connection_close.php");

        $tree = [];
        foreach ($rows as $r) {
            $sid = $r['sport_id'];
            if (!isset($tree[$sid])) {
                $tree[$sid] = [
                    'id'          => $sid,
                    'name'        => $r['sport_name'],
                    'image_path'  => $r['image_path'],
                    'stage_total' => 0,
                    'categories'  => [],
                ];
            }
            if ($r['category_id'] === null) {
                continue;
            }
            $cid = $r['category_id'];
            if (!isset($tree[$sid]['categories'][$cid])) {
                $tree[$sid]['categories'][$cid] = [
                    'id'     => $cid,
                    'name'   => $r['category_name'],
                    'stages' => [],
                ];
            }
            if ($r['stage_id'] === null) {
                continue;
            }
            $tree[$sid]['categories'][$cid]['stages'][] = [
                'id'         => $r['stage_id'],
                'name'       => $r['stage_name'],
                'start_date' => $r['start_date'],
                'end_date'   => $r['end_date'],
                'count_team' => $r['count_team'],
            ];
            $tree[$sid]['stage_total']++;
        }
        return $tree;
    }
}
?>  