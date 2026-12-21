<?php
declare(strict_types=1);

namespace App\Application\CompleteReminder\Component;

use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class Run
{
    public function __construct(private Gateway $gateway) {}
    public function __invoke(Input $input): Reply|Problem
    {
        $a=$input->data; foreach (['id','occurrence'] as $name) if (!is_string($a[$name]??null)||trim($a[$name])==='') return new Problem('invalid_input',"$name is required.");
        $result=$this->gateway->execute('CompleteReminder',['id'=>$a['id'],'occurrence'=>$a['occurrence']]);
        if ($result instanceof Problem) return $result;
        $payload=$result->data['doneAutomationReminder']??null;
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
