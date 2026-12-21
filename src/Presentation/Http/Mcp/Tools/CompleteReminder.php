<?php
declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Presentation\Http\Mcp\Tool;

final class CompleteReminder implements Tool
{
    public function name(): string { return 'complete_reminder'; }
    public function description(): string { return 'Complete only the current reminder occurrence. Read the reminder first and pass its latest occurrence token.'; }
    public function inputSchema(): array { return ['type'=>'object','properties'=>['id'=>['type'=>'string','minLength'=>1],'occurrence'=>['type'=>'string','minLength'=>1]],'required'=>['id','occurrence'],'additionalProperties'=>false]; }
    public function outputSchema(): array { return ['type'=>'object','properties'=>['reminder'=>self::receiptSchema()],'required'=>['reminder']]; }
    public function readOnly(): bool { return false; }
    public function operation(): string { return 'CompleteReminder'; }
    private static function receiptSchema(): array
    {
        $fields=array_fill_keys(['id','title','status','occurrence','date','dueAt','source'],['type'=>'string']);
        $fields['revision']=['type'=>'integer']; $fields['nextAlert']=$fields['snoozedUntil']=['type'=>['string','null']];
        return ['type'=>'object','properties'=>$fields,'required'=>array_keys($fields)];
    }
}
