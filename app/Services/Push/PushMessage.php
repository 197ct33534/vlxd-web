<?php

namespace App\Services\Push;

/** Nội dung một thông báo; `tag` để trình duyệt gộp các thông báo cùng chủ đề. */
final class PushMessage
{
    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly string $url,
        public readonly string $tag,
    ) {
    }

    /** @return array{title: string, body: string, url: string, tag: string} */
    public function toArray(): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'tag' => $this->tag];
    }

    /** @param array{title: string, body: string, url: string, tag: string} $data */
    public static function fromArray(array $data): self
    {
        return new self($data['title'], $data['body'], $data['url'], $data['tag']);
    }
}
