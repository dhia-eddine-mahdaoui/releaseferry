<?php
declare(strict_types=1);
namespace Ferry;

use InvalidArgumentException;
use stdClass;

/** Validate saved HTTP exchanges against the fields consumed by one client. */
final class Contract
{
    private const TYPES = ['string','int','number','bool','list','object','timestamp','null'];

    public static function load(string $json): stdClass
    {
        if (strlen($json)>2000000) throw new InvalidArgumentException('File exceeds 2 MB.');
        $doc=json_decode($json,false,32,JSON_THROW_ON_ERROR);
        if (!$doc instanceof stdClass) throw new InvalidArgumentException('Expected a JSON object.');
        return $doc;
    }

    public static function compare(stdClass $contract, stdClass $base, stdClass $next): array
    {
        $cases=(array)$contract;
        if (!$cases || count($cases)>100) throw new InvalidArgumentException('Declare 1 to 100 cases.');
        $rows=[];
        $blocked=false;
        $invalid=false;
        foreach ($cases as $id=>$rule) {
            if (!is_string($id)||!preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,48}$/D',$id)
                || !$rule instanceof stdClass || !is_string($rule->route??null)
                || !is_int($rule->status??null) || !($rule->fields??null) instanceof stdClass
                || !(array)$rule->fields || count((array)$rule->fields)>100) {
                throw new InvalidArgumentException('Each named case needs a route, numeric status and field rules.');
            }
            if (array_diff(array_keys((array)$rule),['route','status','fields','enums']) || !($rule->enums??new stdClass) instanceof stdClass) {
                throw new InvalidArgumentException('Unexpected rule keys or invalid enums object.');
            }
            foreach (($rule->enums??[]) as $key=>$values) {
                if (!property_exists($rule->fields,$key) || !is_array($values) || !$values || count($values)>100 || count(array_filter($values,'is_string'))!==count($values)) {
                    throw new InvalidArgumentException('Enum rules must refer to a declared path with a nonempty list of strings.');
                }
            }
            $before=self::check($rule,$base->$id??null);
            $after=self::check($rule,$next->$id??null);
            $invalid=$invalid||!empty($before);
            $blocked=$blocked||!empty($after);
            $rows[]=['case'=>$id,'route'=>$rule->route,'baseline'=>$before,'candidate'=>$after];
        }
        return ['decision'=>$invalid?'invalid':($blocked?'block':'pass'),'cases'=>$rows];
    }

    private static function check(stdClass $rule,mixed $sample): array
    {
        $errors=[];
        foreach ($rule->fields as $path=>$spec) {
            if (!is_string($path)||!preg_match('~^/(body|headers)(/[a-zA-Z0-9_-]+|/\*){0,10}$~D',$path)
                ||!is_string($spec)||array_diff(explode('|',$spec),self::TYPES)) {
                throw new InvalidArgumentException('Invalid field path or type: '.$path);
            }
        }
        if (!$sample instanceof stdClass) return [['path'=>'/','expected'=>'Captured exchange','actual'=>'Missing']];
        foreach (['route','status'] as $key) {
            if (($sample->$key??null)!==$rule->$key) {
                $errors[]=['path'=>'/'.$key,'expected'=>(string)$rule->$key,'actual'=>is_scalar($sample->$key??null)?(string)$sample->$key:'Missing'];
            }
        }
        if ($errors) return $errors;
        if (isset($sample->headers) && is_object($sample->headers)) {
            $sample=clone $sample;
            $sample->headers=(object)array_change_key_case((array)$sample->headers);
        }
        $visits=0;
        foreach ($rule->fields as $path=>$spec) {
            $parts=explode('/',ltrim($path,'/'));
            if ($parts[0]==='headers' && isset($parts[1])) $parts[1]=strtolower($parts[1]);
            self::walk($sample,$parts,'',$spec,$rule,$errors,$visits);
        }
        return $errors;
    }

    private static function walk(mixed $value,array $parts,string $path,string $spec,stdClass $rule,array &$errors,int &$visits): void
    {
        if (++$visits>25000 || count($errors)>=150) throw new InvalidArgumentException('Case too large. Split into smaller captures.');
        if (!$parts) {
            $actual=match(true) {
                is_object($value)=>'object',is_array($value)=>'list',is_float($value)=>'number',default=>get_debug_type($value)
            };
            $allowed=explode('|',$spec);
            $valid=in_array($actual,$allowed,true)
                || ($actual==='int' && in_array('number',$allowed,true))
                || ($actual==='string' && in_array('timestamp',$allowed,true) && self::date($value));
            $key=preg_replace('~/[0-9]+(?=/|$)~','/*',$path);
            if (isset($rule->enums->$key)) {
                $enum=$rule->enums->$key;
                if (!is_array($enum)||!$enum) throw new InvalidArgumentException('Enum must be a nonempty list.');
                if ($valid&&!in_array($value,$enum,true)) {
                    $valid=false;
                    $spec=implode(' or ',$enum);
                    $actual=is_scalar($value)?(string)$value:$actual;
                }
            }
            if (!$valid) $errors[]=['path'=>$path,'expected'=>$spec,'actual'=>$actual];
            return;
        }
        $segment=array_shift($parts);
        if ($segment==='*') {
            if (!is_array($value)) {
                $errors[]=['path'=>$path,'expected'=>'list','actual'=>get_debug_type($value)];
                return;
            }
            foreach ($value as $i=>$child) self::walk($child,$parts,$path.'/'.$i,$spec,$rule,$errors,$visits);
        } elseif ($value instanceof stdClass && property_exists($value,$segment)) {
            self::walk($value->$segment,$parts,$path.'/'.$segment,$spec,$rule,$errors,$visits);
        } else {
            $errors[]=['path'=>$path.'/'.$segment,'expected'=>$parts?'Container':$spec,'actual'=>'Missing'];
        }
    }

    private static function date(string $value): bool
    {
        return preg_match('/^(\d{4})-(\d\d)-(\d\d)T([01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d+)?(?:Z|[+-](?:0\d|1[0-4]):[0-5]\d)$/D',$value,$m)
            && checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
    }
}
