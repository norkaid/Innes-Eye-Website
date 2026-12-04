<?php

namespace App\Core;

class Route
{
    public ?string $name = null;

    /** @var array<string,string> */
    private array $wheres = [];

    public function __construct(
        private Router $router,
        public array $methods,
        public string $path,
        public mixed $action,
        public array $middleware,
        private string $namePrefix = '',
    ) {}

    public function name(string $name): static
    {
        $this->name = $this->namePrefix.$name;
        $this->router->registerName($this->name, $this);

        return $this;
    }

    public function where(string $param, string $pattern): static
    {
        $this->wheres[$param] = $pattern;

        return $this;
    }

    public function middleware(string ...$middleware): static
    {
        $this->middleware = array_merge($this->middleware, $middleware);

        return $this;
    }

    /** @return array<string,string>|null */
    public function matches(string $path): ?array
    {
        $parts = preg_split('/(\{\w+\})/', $this->path, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $regex = '';
        foreach ($parts as $part) {
            if (preg_match('/^\{(\w+)\}$/', $part, $p)) {
                $regex .= '(?P<'.$p[1].'>'.($this->wheres[$p[1]] ?? '[^/]+').')';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }
        if (! preg_match('#^'.$regex.'$#u', $path, $m)) {
            return null;
        }

        return array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
    }
}
