/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

import {container} from 'tsyringe';
import {MoveDialogInterface} from './MoveDialogInterface.ts';
import MoveDialog from './MoveDialog.ts';

container.registerSingleton(MoveDialogInterface, MoveDialog);
