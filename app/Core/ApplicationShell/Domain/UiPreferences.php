<?php

namespace App\Core\ApplicationShell\Domain;

class UiPreferences
{
    public const ACCENTS = ['default' => 'Default', 'clean-default' => 'Clean Default', 'grey' => 'Grey', 'stone' => 'Stone', 'forest' => 'Forest', 'ruby' => 'Ruby', 'quartz' => 'Quartz', 'aurora' => 'Aurora', 'cooper' => 'Cooper', 'safron' => 'Safron', 'plum' => 'Plum'];

    public const DEFAULTS = ['theme' => 'light', 'accent' => 'default', 'sidebar_collapsed' => false];
}
