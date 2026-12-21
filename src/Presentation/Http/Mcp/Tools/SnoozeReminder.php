<?php
declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Presentation\Http\Mcp\Tool;

final class SnoozeReminder implements Tool
{
    public function name(): string { return 'snooze_reminder'; }
    public function description(): string { return 'Snooze the current reminder occurrence to an ISO 8601 instant with an explicit offset. Read the reminder first.'; }
    public function inputSchema(): array { return ['type'=>'object','properties'=>['id'=>['type'=>'string','minLength'=>1],'occurrence'=>['type'=>'string','minLength'=>1],'until'=>['type'=>'string','format'=>'date-time']],'required'=>['id','occurrence','until'],'additionalProperties'=>false]; }
    public function outputSchema(): array { return ['type'=>'object','properties'=>['reminder'=>self::receiptSchema()],'required'=>['reminder']]; }
    public function readOnly(): bool { return false; }
    public function operation(): string { return 'SnoozeReminder'; }
    private static function receiptSchema(): array
    {
        $fields=array_fill_keys(['id','title','status','occurrence','date','dueAt','source'],['type'=>'string']);
        $fields['revision']=['type'=>'integer']; $fields['nextAlert']=$fields['snoozedUntil']=['type'=>['string','null']];
        return ['type'=>'object','properties'=>$fields,'required'=>array_keys($fields)];
    }
}
