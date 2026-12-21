<?php
declare(strict_types=1);

namespace App\Application\SnoozeReminder\Component;

use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Safe\DateTimeImmutable;
use function Safe\preg_match;

final readonly class Run
{
    public function __construct(private Gateway $gateway) {}
    public function __invoke(Input $input): Reply|Problem
    {
        $a=$input->data; foreach (['id','occurrence'] as $name) if (!is_string($a[$name]??null)||trim($a[$name])==='') return new Problem('invalid_input',"$name is required.");
        $until=$a['until']??null;
        if (!is_string($until)||preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?(?:Z|[+-]\d{2}:\d{2})$/D',$until)!==1) return new Problem('invalid_input','until must be an ISO 8601 date-time with Z or an explicit offset.');
        if (!checkdate((int)substr($until,5,2),(int)substr($until,8,2),(int)substr($until,0,4))||(int)substr($until,11,2)>23) return new Problem('invalid_input','until must be a valid ISO 8601 date-time with an explicit offset.');
        $instant=new DateTimeImmutable($until);
        if (abs($instant->getOffset())>50400) return new Problem('invalid_input','until must be a valid ISO 8601 date-time with an explicit offset.');
        $result=$this->gateway->execute('SnoozeReminder',['id'=>$a['id'],'occurrence'=>$a['occurrence'],'until'=>$instant->format(DATE_ATOM)]);
        if ($result instanceof Problem) return $result;
        $payload=$result->data['snoozeAutomationReminder']??null;
        if (!is_array($payload)) return new Problem('uncertain','Verify the reminder in Admin before retrying.');
        $errors=$payload['userErrors']??[];
        if (is_array($errors)&&$errors!==[]) {
            $first=$errors[0]??null;
            if (!is_array($first)) return new Problem('invalid_input','The reminder request was refused. Check the supplied reminder details.');
            $code=$first['code']??''; $path=is_array($first['path']??null)?($first['path'][0]??null):null;
            if ($code==='NOT_FOUND') return new Problem('not_found','That reminder could not be found. Check the reminder ID in Admin.');
            if ($code==='CONFLICT'||($code==='INVALID_REMINDER'&&$path==='occurrence')) return new Problem('conflict','The reminder changed since it was read. Fetch it again and use its current occurrence token.');
            return new Problem('invalid_input','The reminder request was refused. Check the supplied reminder details.');
        }
        return is_array($payload['reminder']??null)?new Reply(['reminder'=>$payload['reminder']]):new Problem('uncertain','Verify the reminder in Admin before retrying.');
    }
}
