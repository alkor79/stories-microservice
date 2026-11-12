<?php

namespace App\Service;

final class QueryService
{    
    private const KEEP = 3;
    private const MAX_SQL = 300;

    private int $count = 0;
    private float $totalMs = 0;


    /** @var list<array(ms:float, sql:string)> */
    private array $slowest = [];
    
    public function record(float $ms, string $sql): void
    {
        ++$this->count;
        $this->totalMs += $ms;

        $this->slowest[]=['ms' => round($ms, 2),'sql' => mb_strimwidth(preg_replace('/\s+/', ' ', trim($sql)), 0, self::MAX_SQL, '…')];
        usort($this->slowest,fn($a,$b)=> $b['ms'] <=> $a['ms']);
        $this->slowest = array_slice($this->slowest,0, self::KEEP);
    } 

    public function slowest():array
    {
        return $this->slowest;
    }

    public function count():int
    {
        return $this->count;
    }
    
    public function totalMs(): float
    {
        return $this->totalMs;
    }

    public function reset():void
    {
        $this->count = 0;
        $this->totalMs = 0;
        $this->slowest = [];
    }
}