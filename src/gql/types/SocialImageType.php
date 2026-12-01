<?php

namespace bensomething\placard\gql\types;

use bensomething\placard\fields\SocialImage;
use bensomething\placard\models\SocialImageValue;
use bensomething\placard\Plugin;
use Craft;
use craft\base\ElementInterface;
use craft\elements\Entry;
use craft\gql\base\ObjectType;
use craft\gql\GqlEntityRegistry;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;

/**
 * The Social Image field's GraphQL type. Its source is what
 * {@see resolveField()} gives: the field's value and the entry it belongs to,
 * as the share URL depends on the entry.
 */
class SocialImageType extends ObjectType
{
    public const NAME = 'PlacardSocialImage';

    public static function getType(): ObjectType
    {
        return GqlEntityRegistry::getOrCreate(self::NAME, fn() => new self([
            'name' => self::NAME,
            'fields' => fn() => Craft::$app->getGql()->prepareFieldDefinitions([
                'source' => [
                    'name' => 'source',
                    'type' => Type::nonNull(Type::string()),
                    'description' => '`card`, `custom`, or `field:<handle>` for an image field.',
                ],
                'style' => [
                    'name' => 'style',
                    'type' => Type::string(),
                    'description' => 'The card style chosen, or null for the default.',
                ],
                'assetId' => [
                    'name' => 'assetId',
                    'type' => Type::int(),
                    'description' => 'The custom image’s asset ID, when the source is `custom`.',
                ],
                'url' => [
                    'name' => 'url',
                    'type' => Type::string(),
                    'description' => 'The URL of the image the entry shares: the chosen image cropped to card size, or the generated card.',
                ],
            ], self::NAME),
        ]));
    }

    /**
     * The field's resolver: its value, narrowed as when sharing, with the element.
     *
     * Null off entries, where the field does nothing.
     *
     * @param mixed[] $arguments
     * @return array{value: SocialImageValue, entry: Entry}|null
     */
    public static function resolveField(ElementInterface $source, array $arguments, mixed $context, ResolveInfo $resolveInfo): ?array
    {
        if (!$source instanceof Entry) {
            return null;
        }

        $value = SocialImage::valueFor($source);

        return $value ? ['value' => $value, 'entry' => $source] : null;
    }

    protected function resolve(mixed $source, array $arguments, mixed $context, ResolveInfo $resolveInfo): mixed
    {
        /** @var array{value: SocialImageValue, entry: Entry} $source */
        $value = $source['value'];

        return match ($resolveInfo->fieldName) {
            'source' => $value->source,
            'style' => $value->style,
            'assetId' => $value->source === SocialImageValue::CUSTOM ? $value->assetId : null,
            'url' => Plugin::getInstance()->getGenerator()->shareImageUrl($source['entry']),
            default => null,
        };
    }
}
