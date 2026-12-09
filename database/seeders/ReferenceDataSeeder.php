<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use App\Models\Position;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [];

        foreach ([
            ['SALES', 'Sales'],
            ['INV', 'Inventory'],
            ['HR', 'Human Resources'],
            ['ADMIN', 'Administration'],
            ['SERVICES', 'Technical Services'],
        ] as [$code, $name]) {
            $departments[$code] = Department::query()->updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'is_active' => true],
            );
        }

        foreach ([
            ['SALES-ASSOC', 'Sales Associate', 'SALES'],
            ['STOCK-CLERK', 'Stock Clerk', 'INV'],
            ['HR-OFFICER', 'HR Officer', 'HR'],
            ['ADMIN-STAFF', 'Administrator', 'ADMIN'],
            ['TECHNICIAN', 'Technician', 'SERVICES'],
            ['INSTALLER', 'Installer', 'SERVICES'],
        ] as [$code, $title, $departmentCode]) {
            Position::query()->updateOrCreate(
                ['code' => $code],
                [
                    'department_id' => $departments[$departmentCode]->id,
                    'title' => $title,
                    'is_active' => true,
                ],
            );
        }

        foreach (['Electronics', 'Groceries', 'Apparel', 'Home & Living', 'Stationery', 'Accessories'] as $name) {
            Category::query()->firstOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }

        foreach ([['Piece', 'pc'], ['Box', 'box'], ['Meter', 'm']] as [$name, $abbreviation]) {
            Unit::query()->firstOrCreate(
                ['abbreviation' => $abbreviation],
                ['name' => $name],
            );
        }
    }
}
