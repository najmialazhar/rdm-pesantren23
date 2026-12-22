<?php

namespace App\Modules\AccessControl\Http\Controllers;

use App\Modules\AccessControl\Queries\UserListQuery;
use App\Shared\Support\TablePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowBackupRestoreController
{
    public function __invoke(Request $request, UserListQuery $query): View
    {
        return view('access-control.backup', [
            'archives' => TablePaginator::paginate($query->backupArchives(), $request),
        ]);
    }
}
