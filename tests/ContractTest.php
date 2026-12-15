<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
use Ferry\Contract;
use Ferry\Replay;

final class ContractTest extends TestCase
{
    private stdClass $policy;
    private stdClass $base;
    private stdClass $candidate;

    protected function setUp(): void
    {
        $this->policy=Contract::load(file_get_contents(__DIR__.'/../examples/current.json'));
        $this->base=Contract::load(file_get_contents(__DIR__.'/../examples/captures.json'))->releases->stable;
        $this->candidate=Contract::load(json_encode($this->base, JSON_THROW_ON_ERROR));
    }

    private function check():array
    {
        return Contract::compare($this->policy,$this->base,$this->candidate);
    }

    public function testNullIsNotAnAbsentField():void
    {
        unset($this->candidate->west->body->events[0]->ends_at);
        $this->assertSame('block',$this->check()['decision']);
        $this->assertSame('Missing',$this->check()['cases'][2]['candidate'][0]['actual']);
    }

    public function testSecondElementHasIndexedEvidence():void
    {
        $this->candidate->central->body->events[1]->id='123';
        $this->assertSame('/body/events/1/id',$this->check()['cases'][0]['candidate'][0]['path']);
    }

    public function testInvalidTimestamp():void
    {
        $this->candidate->central->body->events[1]->ends_at='2027-02-29T01:00:00Z';
        $this->assertSame('block',$this->check()['decision']);
    }

    public function testInvalidReferenceCannotPass():void
    {
        unset($this->base->north);
        $this->assertSame('invalid',$this->check()['decision']);
    }

    public function testExpectedErrorAndNewFieldsAreCompatible():void
    {
        $this->candidate->central->body->extra=true;
        $this->candidate->central->headers=(object)['x-total-count'=>'2'];
        $this->assertSame('pass',$this->check()['decision']);
    }

    public function testUnexpectedErrorBody():void
    {
        $this->candidate->unknown->body->code='invalid_route';
        $this->assertSame('block',$this->check()['decision']);
    }

    public function testWrongEndpoint():void
    {
        $this->candidate->unknown->route='GET /other';
        $this->assertSame('block',$this->check()['decision']);
    }

    public function testObjectCannotReplaceEmptyList():void
    {
        $this->candidate->empty->body->events=new stdClass;
        $this->assertSame('block',$this->check()['decision']);
    }

    public function testUnknownRulesFailClosed():void
    {
        $this->policy->central->enums->{'/body/events/*/typo'}=['planned'];
        $this->expectException(InvalidArgumentException::class);
        $this->check();
    }

    public function testRealRouterAndConsumer():void
    {
        $result=Replay::run(Contract::load(file_get_contents(__DIR__.'/../examples/captures.json')));
        $m=$result['matrix'];
        $this->assertSame(['pass','block','pass'],array_column($m['current'],'decision'));
        $this->assertSame(['block','block','pass'],array_column($m['next'],'decision'));
        $this->assertSame(404,$m['next']['bridge']['http']['unknown']);
        $this->assertSame(502,$m['current']['breaking']['http']['north']);
    }

    public function testConsumerRejectsIncorrectCountEvenWhenTypeIsCorrect():void
    {
        $capture=Contract::load(file_get_contents(__DIR__.'/../examples/captures.json'));
        $capture->releases->bridge->central->headers->{'X-Total-Count'}='0';
        $this->assertSame('block',Replay::run($capture)['matrix']['current']['bridge']['decision']);
    }
}
