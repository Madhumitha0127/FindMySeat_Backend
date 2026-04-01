#!/usr/bin/env python3
"""
Generate seating arrangement from a CSV of students.
Input CSV columns: ROLL_NO,SUBCODE,DEPARTMENT,SECTION
Rules:
 - Each room has 4 tables.
 - Each table has 8 seats.
 - Students sharing the same (DEPARTMENT,SUBCODE) must NOT be placed on the same table.
The script creates an output CSV: <input>_seating_output.csv with blocks per room.
Usage:
  python generate_seating.py uploads/1765162347_Exam_Seating_dataset.csv
"""
import csv
import sys
import os
from collections import defaultdict

TABLES_PER_ROOM = 4
SEATS_PER_TABLE = 8


def read_students(path):
    students = []
    with open(path, newline='', encoding='utf-8') as f:
        reader = csv.DictReader(f)
        for row in reader:
            roll = (row.get('ROLL_NO') or '').strip()
            sub = (row.get('SUBCODE') or '').strip()
            dept = (row.get('DEPARTMENT') or '').strip()
            sect = (row.get('SECTION') or '').strip()
            if not roll:
                continue
            students.append({'roll': roll, 'sub': sub, 'dept': dept, 'section': sect})
    return students


class Table:
    def __init__(self, room_no, table_no):
        self.room = room_no
        self.table = table_no
        self.students = []  # list of student dicts
        self.group_keys = set()  # set of (dept,sub) placed here

    def can_place(self, group_key):
        return len(self.students) < SEATS_PER_TABLE and group_key not in self.group_keys

    def place(self, student, group_key):
        self.students.append(student)
        self.group_keys.add(group_key)


class RoomManager:
    def __init__(self):
        self.tables = []
        self.room_count = 0

    def add_room(self):
        self.room_count += 1
        for t in range(1, TABLES_PER_ROOM + 1):
            self.tables.append(Table(self.room_count, t))

    def find_table_for(self, group_key):
        # return the table with smallest fill that can place this group_key
        candidates = [tb for tb in self.tables if tb.can_place(group_key)]
        if not candidates:
            return None
        candidates.sort(key=lambda tb: len(tb.students))
        return candidates[0]

    def ensure_tables_available(self):
        if not self.tables:
            self.add_room()

    def get_rooms(self):
        # return a mapping room_no -> list of tables (sorted by table number)
        rooms = defaultdict(list)
        for tb in self.tables:
            rooms[tb.room].append(tb)
        for r in rooms:
            rooms[r].sort(key=lambda x: x.table)
        return dict(sorted(rooms.items()))


def assign_students(students):
    # Group by (dept,sub)
    groups = defaultdict(list)
    for s in students:
        key = (s['dept'], s['sub'])
        groups[key].append(s)

    # Sort groups by size desc (place big groups first)
    groups_items = sorted(groups.items(), key=lambda kv: -len(kv[1]))

    rm = RoomManager()
    rm.ensure_tables_available()

    for group_key, members in groups_items:
        for student in members:
            table = rm.find_table_for(group_key)
            if table is None:
                # no existing table can accept this group -> add a new room and retry
                rm.add_room()
                table = rm.find_table_for(group_key)
                if table is None:
                    # Should not happen, but guard
                    raise RuntimeError('Unable to find table after adding room')
            table.place(student, group_key)

    return rm.get_rooms()


def write_output(rooms_map, out_path):
    # We'll write a CSV that lists each room as a block of SEATS_PER_TABLE rows.
    # Columns: Room, then for each table: T{n}_S1 ... T{n}_S{SEATS_PER_TABLE}
    headers = ['Room']
    for t in range(1, TABLES_PER_ROOM + 1):
        for s in range(1, SEATS_PER_TABLE + 1):
            headers.append(f'T{t}_S{s}')

    with open(out_path, 'w', newline='', encoding='utf-8') as f:
        writer = csv.writer(f)
        writer.writerow(headers)

        for room_no, tables in rooms_map.items():
            # ensure we have TABLES_PER_ROOM tables for this room (should be)
            # build seat matrix: tables x SEATS_PER_TABLE
            seat_matrix = []
            for tb in tables:
                seats = [stu['roll'] for stu in tb.students]
                # pad to SEATS_PER_TABLE
                seats += [''] * (SEATS_PER_TABLE - len(seats))
                seat_matrix.append(seats)

            # for seat row i (0..SEATS_PER_TABLE-1) write a row with seat i across tables
            for i in range(SEATS_PER_TABLE):
                row = [room_no]
                for t in range(TABLES_PER_ROOM):
                    row.append(seat_matrix[t][i] if t < len(seat_matrix) else '')
                # if there are more seat columns remaining (due to header format), append them
                # But header expects TABLES_PER_ROOM * SEATS_PER_TABLE columns, we currently have 1 + TABLES_PER_ROOM entries
                # So append remaining seats for each table (we already added one seat per table for this row)
                # Actually, our format places SEATS_PER_TABLE rows; each row must include exactly TABLES_PER_ROOM entries after Room.
                # Already satisfied.
                writer.writerow(row)


def main():
    if len(sys.argv) < 2:
        print('Usage: python generate_seating.py <input_csv>')
        sys.exit(1)

    input_path = sys.argv[1]
    if not os.path.isfile(input_path):
        print('Input file not found:', input_path)
        sys.exit(1)

    students = read_students(input_path)
    if not students:
        print('No students found in input')
        sys.exit(1)

    rooms_map = assign_students(students)

    base = os.path.splitext(input_path)[0]
    out_csv = base + '_seating_output.csv'
    write_output(rooms_map, out_csv)

    print('Seating written to', out_csv)


if __name__ == '__main__':
    main()
