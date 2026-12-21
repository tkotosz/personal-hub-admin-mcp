<?php
declare(strict_types=1);

namespace App\Application\SetReminder\Component;

use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use DateTimeZone;
use function Safe\preg_match;

final readonly class Run
{
    public function __construct(private Gateway $gateway, private DateTimeZone $zone) {}
    public function __invoke(Input $input): Reply|Problem
    {
        $a=$input->data; $title=$a['title']??null; $date=$a['date']??null; $key=$a['key']??null;
        if (!is_string($title)||trim($title)===''||!is_string($date)||preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)!==1||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))||!is_string($key)||trim($key)==='') return new Problem('invalid_input','title, valid date and key are required.');
        if (isset($a['time']) && (!is_string($a['time'])||preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$a['time'])!==1)) return new Problem('invalid_input','time must use 24-hour HH:MM format.');
        if (isset($a['type'])&&!in_array($a['type'],['at','event','deadline'],true)) return new Problem('invalid_input','type must be at, event or deadline.');
        $definition=['title'=>trim($title),'date'=>$date,'zone'=>$this->zone->getName()];
        foreach (['time','type','repeat','context','sticky'] as $name) if (array_key_exists($name,$a)) $definition[$name]=$a[$name];
        $result=$this->gateway->execute('SetReminder',['definition'=>$definition,'key'=>$key]);
        return $result instanceof Problem ? $result : $this->receipt($result->data,'createAutomationReminder',['definition'=>$definition]);
    }
    /** @param array<string, mixed> $data
     *  @param array<string, mixed> $variables
     */
    private function receipt(array $data,string $field,array $variables): Reply|Problem
    {
        $payload=$data[$field]??null;
        if (!is_array($payload)) return new Problem('uncertain','Check the agenda before retrying. No receipt was returned.');
        return $this->mapPayload($payload,$variables);
    }
    /** @param array<mixed, mixed> $payload
     *  @param array<string, mixed> $variables
     */
    private function mapPayload(array $payload,array $variables): Reply|Problem
    {
        $errors=$payload['userErrors']??[];
        if (is_array($errors)&&isset($errors[0])&&is_array($errors[0])) return new Problem(($errors[0]['code']??'')==='NOT_FOUND'?'not_found':'invalid_input','The reminder request was refused. Check the supplied reminder details.');
        if (!is_array($payload['reminder']??null)) return new Problem('uncertain','Verify the reminder in Admin before retrying.');
        $record=$payload['reminder'];
        $definition=$variables['definition']??null;
        if (is_array($definition)&&is_array($record['definition']??null)) foreach ($definition as $name=>$value) if (($record['definition'][$name]??null)!==$value) return new Problem('conflict','This key already names a different reminder. Check the agenda first.');
        unset($record['definition']); return new Reply(['reminder'=>$record]);
    }
}
