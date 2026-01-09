<?php
class miniRedis {
    private $count;
    private $socket;
    private $buffer = '';

    public function __construct($hostname = 'localhost', $port = 6379) {
        $this->count = 0;
        $this->socket = fsockopen($hostname, $port);
    }

    public function write($s) {
        fwrite($this->socket, $s . "\r\n");
        return $this->count++;
    }

    public function read() {
        if ($this->count > 0) {
            $this->count--;
            return $this->parseResponse();
        }
        return null;
    }

    private function parseResponse() {
        $line = $this->readLine();
        if ($line === false) return null;

        $type = $line[0];
        $payload = substr($line, 1);

        switch ($type) {
            case '+': // Simple String
                return $payload;
            case '-': // Error
                return $payload; // Return error message
            case ':': // Integer
                return intval($payload);
            case '$': // Bulk String
                $len = intval($payload);
                if ($len == -1) return null;
                $data = $this->readBytes($len);
                $this->readBytes(2); // Discard CRLF
                return $data;
            case '*': // Array
                $count = intval($payload);
                if ($count == -1) return null;
                $data = array();
                for ($i = 0; $i < $count; $i++) {
                    $data[] = $this->parseResponse();
                }
                return $data;
            default:
                // Handle unknown types or protocol errors
                return null;
        }
    }

    private function readLine() {
        while (($pos = strpos($this->buffer, "\r\n")) === false) {
            $chunk = fread($this->socket, 1024);
            if ($chunk === false || $chunk === '') return false;
            $this->buffer .= $chunk;
        }
        $line = substr($this->buffer, 0, $pos);
        $this->buffer = substr($this->buffer, $pos + 2);
        return $line;
    }

    private function readBytes($len) {
        while (strlen($this->buffer) < $len) {
            $chunk = fread($this->socket, 1024);
            if ($chunk === false || $chunk === '') return false;
            $this->buffer .= $chunk;
        }
        $data = substr($this->buffer, 0, $len);
        $this->buffer = substr($this->buffer, $len);
        return $data;
    }
}
