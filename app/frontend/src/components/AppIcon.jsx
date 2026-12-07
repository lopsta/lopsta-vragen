import React from 'react';
import { Icon } from '@iconify/react';
import { icons } from './icons';
export default function AppIcon({ name, width = 20, ...rest }) { return <Icon icon={icons[name] || icons.survey} width={width} {...rest} />; }
