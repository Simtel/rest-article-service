<?php

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     *
     * @return void
     */
    public function testExample(): void
    {
        $this->get('/');

        $this->assertEquals(
            $this->app->version(),
            $this->response->getContent()
        );
    }

    public function testXDebugHashAbsent(): void
    {
        $this->get('/api/info');

        $this->assertFalse($this->response->headers->has('X-DEBUG-HASH'));
    }
}
