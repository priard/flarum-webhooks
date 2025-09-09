<?php

/*
 * This file is part of fof/webhooks.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\Webhooks\Adapters\Mattermost;

use FoF\Webhooks\Response;

class Adapter extends \FoF\Webhooks\Adapters\Adapter
{
    /**
     * {@inheritdoc}
     */
    const NAME = 'mattermost';

    /**
     * {@inheritdoc}
     */
    protected $exception = MattermostException::class;

    /**
     * Sends a message through the webhook.
     *
     * @param string   $url
     * @param Response $response
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws MattermostException
     */
    public function send(string $url, Response $response)
    {
        $res = $this->request($url, [
            'username'    => $this->getTitle($response),
            'icon_url'    => $this->getAvatarUrl(),
            'text'        => $response->getExtraText(),
            'attachments' => [
                $this->toArray($response),
            ],
        ]);

        if ($res->getStatusCode() >= 400) {
            throw new MattermostException($res, $url);
        }
    }

    /**
     * @param Response $response
     *
     * @return array
     */
    public function toArray(Response $response): array
    {
        $data = [
            'fallback'   => $response->description.($response->author->exists ? ' - '.$response->author->display_name : ''),
            'color'      => $response->color,
            'title'      => $response->title,
            'title_link' => $response->url,
            'text'       => $response->description,
            'footer'     => $this->settings->get('forum_title'),
            'fields'     => $response->getIncludeTags() ? [
                [
                    'title' => 'Tags',
                    'value' => implode(', ', $response->getTags()),
                    'short' => false,
                ],
            ] : null,
        ];

        if ($response->author->exists) {
            $data['author_name'] = $response->author->display_name;
            $data['author_link'] = $response->getAuthorUrl();
            $data['author_icon'] = $response->author->avatar_url;
        }

        return $data;
    }

    /**
     * @param string $url
     *
     * @return bool
     */
    public static function isValidURL(string $url): bool
    {
        // Mattermost webhooks typically have /hooks/ in the URL
        // But we allow any URL as self-hosted instances can have different configurations
        return true;
    }
}