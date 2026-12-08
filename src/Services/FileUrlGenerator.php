<?php

declare(strict_types=1);

namespace Drupal\edw_document\Services;

use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Decorates the file URL generator to always return absolute URLs.
 */
final class FileUrlGenerator implements FileUrlGeneratorInterface {

  /**
   * Constructs a new FileUrlGenerator.
   *
   * @param \Drupal\Core\File\FileUrlGeneratorInterface $inner
   *   The decorated file URL generator.
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request stack.
   */
  public function __construct(
    private readonly FileUrlGeneratorInterface $inner,
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function generateString(string $uri): string {
    return $this->inner->generateString($uri);
  }

  /**
   * {@inheritdoc}
   */
  public function generateAbsoluteString(string $uri): string {
    $url = $this->inner->generateAbsoluteString($uri);
    $request = $this->requestStack->getCurrentRequest();
    if ($request && str_starts_with($url, '/') && !str_starts_with($url, '//')) {
      $url = $request->getSchemeAndHttpHost() . $url;
    }
    return $url;
  }

  /**
   * {@inheritdoc}
   */
  public function generate(string $uri): Url {
    return $this->inner->generate($uri);
  }

  /**
   * {@inheritdoc}
   */
  public function transformRelative(string $file_url, bool $root_relative = TRUE): string {
    return $this->inner->transformRelative($file_url, $root_relative);
  }

}
