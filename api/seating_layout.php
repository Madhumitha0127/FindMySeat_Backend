<?php
function get_room_layout($room_no = "R101") {
    return [
        "room_no" => $room_no,
        "tables" => [
            ["table_no" => 1, "rows" => 4, "cols" => 5],
            ["table_no" => 2, "rows" => 4, "cols" => 5],
            ["table_no" => 3, "rows" => 4, "cols" => 5],
            ["table_no" => 4, "rows" => 4, "cols" => 5]
        ]
    ];
}
