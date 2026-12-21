<?php
declare(strict_types=1);

namespace App\Application\GetAgenda\Component;

use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Safe\DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;
use function Safe\preg_match;

final readonly class Run
{
    public function __construct(private Gateway $gateway, private DateTimeZone $zone, private ClockInterface $clock) {}
    public function __invoke(Input $input): Reply|Problem
    {
        $a=$input->data; $from=$this->date($a['from']??null); $to=$this->date($a['to']??null);
        if ($from===null || $to===null) return new Problem('invalid_input','from and to must be valid YYYY-MM-DD dates.');
        $days=(int)(new DateTimeImmutable($from,$this->zone))->diff(new DateTimeImmutable($to,$this->zone))->format('%r%a');
        if ($days<0 || $days>366) return new Problem('invalid_input','to must be on or after from, no more than 366 days later.');
        if (isset($a['first']) && (!is_int($a['first']) || $a['first']<1 || $a['first']>100)) return new Problem('invalid_input','first must be between 1 and 100.');
        $result=$this->gateway->execute('GetAgenda',['from'=>$from,'to'=>$to,'first'=>$a['first']??null,'after'=>$a['after']??null]);
        if ($result instanceof Problem) return $result;
        $agenda=$result->data['automationAgenda']??null;
        if (!is_array($agenda)) return new Problem('unavailable','The agenda is unavailable. Try again shortly.');
        if (($agenda['userErrors']??[])!==[]) return new Problem('invalid_input','The agenda request was refused. Check the date range.');
        $now=$this->clock->now()->setTimezone($this->zone);
        if (!is_array($agenda['nodes']??null)) return new Problem('unavailable','The agenda returned an incomplete result. Try again shortly.');
        foreach ($agenda['nodes'] as &$row) {
            if (is_array($row)&&is_string($row['status']??null)&&is_string($row['dueAt']??null)) {
                $row['overdue']=$row['status']==='OPEN' && new DateTimeImmutable($row['dueAt'])<$now;
            }
        }
        unset($row);
        return new Reply(['from'=>$from,'to'=>$to,'zone'=>$this->zone->getName()]+array_intersect_key($agenda,array_flip(['nodes','totalCount','pageInfo'])));
    }
    private function date(mixed $v): ?string { return is_string($v)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)===1&&checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4))?$v:null; }
}
