<?php
// src/Support/PsrLoggerInterface.php
// Version ultra-simplifiée - tout dans un seul namespace

namespace Psr\Log;

// Éviter les déclarations multiples
if (!interface_exists('Psr\Log\LoggerInterface')) {

    interface LoggerInterface
    {
        public function emergency(string|\Stringable $message, array $context = []): void;
        public function alert(string|\Stringable $message, array $context = []): void;
        public function critical(string|\Stringable $message, array $context = []): void;
        public function error(string|\Stringable $message, array $context = []): void;
        public function warning(string|\Stringable $message, array $context = []): void;
        public function notice(string|\Stringable $message, array $context = []): void;
        public function info(string|\Stringable $message, array $context = []): void;
        public function debug(string|\Stringable $message, array $context = []): void;
        public function log($level, string|\Stringable $message, array $context = []): void;
    }

    trait LoggerTrait
    {
        public function emergency(string|\Stringable $message, array $context = []): void
        {
            $this->log('emergency', $message, $context);
        }

        public function alert(string|\Stringable $message, array $context = []): void
        {
            $this->log('alert', $message, $context);
        }

        public function critical(string|\Stringable $message, array $context = []): void
        {
            $this->log('critical', $message, $context);
        }

        public function error(string|\Stringable $message, array $context = []): void
        {
            $this->log('error', $message, $context);
        }

        public function warning(string|\Stringable $message, array $context = []): void
        {
            $this->log('warning', $message, $context);
        }

        public function notice(string|\Stringable $message, array $context = []): void
        {
            $this->log('notice', $message, $context);
        }

        public function info(string|\Stringable $message, array $context = []): void
        {
            $this->log('info', $message, $context);
        }

        public function debug(string|\Stringable $message, array $context = []): void
        {
            $this->log('debug', $message, $context);
        }

        abstract public function log($level, string|\Stringable $message, array $context = []): void;
    }

    interface LoggerAwareInterface
    {
        public function setLogger(LoggerInterface $logger): void;
    }

    trait LoggerAwareTrait
    {
        protected ?LoggerInterface $logger = null;

        public function setLogger(LoggerInterface $logger): void
        {
            $this->logger = $logger;
        }

        public function getLogger(): ?LoggerInterface
        {
            return $this->logger;
        }
    }

    class NullLogger implements LoggerInterface
    {
        use LoggerTrait;

        public function log($level, string|\Stringable $message, array $context = []): void
        {
            // Ne fait rien
        }
    }

    abstract class AbstractLogger implements LoggerInterface
    {
        use LoggerTrait;

        abstract public function log($level, string|\Stringable $message, array $context = []): void;
    }
}