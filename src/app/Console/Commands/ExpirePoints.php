<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\PointHistory;

class ExpirePoints extends Command
{
    protected $signature = 'points:expire';

    protected $description = '最後の購入から1年たった会員のポイントを失効させる（毎日 4:00）';

    public function handle()
    {
        $limit = date('Y-m-d H:i:s', strtotime('-1 year'));

        $sql = "select u.id, u.points from users u"
            . " left join (select user_id, max(ordered_at) as last_ordered_at from orders group by user_id) o on o.user_id = u.id"
            . " where u.points > 0"
            . " and ((o.last_ordered_at is not null and o.last_ordered_at < '" . $limit . "')"
            . " or (o.last_ordered_at is null and u.created_at < '" . $limit . "'))";
        $users = DB::select($sql);

        foreach ($users as $u) {
            DB::update("update users set points = 0 where id = " . $u->id);

            $history = new PointHistory();
            $history->user_id = $u->id;
            $history->points = -$u->points;
            $history->reason = '有効期限切れ';
            $history->save();
        }

        $this->info('失効：' . count($users) . '人');
    }
}
