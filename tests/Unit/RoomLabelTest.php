<?php

namespace Tests\Unit;

use App\Models\Room;
use PHPUnit\Framework\TestCase;

class RoomLabelTest extends TestCase
{
    public function test_label_does_not_repeat_the_word_kamar(): void
    {
        $this->assertSame('Kamar A-04', Room::label('Kamar A-04'));
        $this->assertSame('Kamar A-04', Room::label('A-04'));
        $this->assertSame('kamar B-01', Room::label('kamar B-01'));
        $this->assertSame('Kamar Kamarin-1', Room::label('Kamarin-1'));
    }
}
