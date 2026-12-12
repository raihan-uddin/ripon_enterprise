<?php

class LoanPersonsController extends Controller
{
	/**
	 * @var string the default layout for the views. Defaults to '//layouts/column2', meaning
	 * using two-column layout. See 'protected/views/layouts/column2.php'.
	 */

    public $layout = '//layouts/column1';
    public $defaultAction = 'admin';
	/**
	 * @return array action filters
	 */
	public function filters()
	{
		return array(
			'rights', // perform access control for CRUD operations
		);
	}

	/**
	 * Specifies the access control rules.
	 * This method is used by the 'accessControl' filter.
	 * @return array access control rules
	 */
	public function accessRules()
	{
		return array(
		);
	}

	/**
	 * Displays a particular model.
	 * @param integer $id the ID of the model to be displayed
	 */
	public function actionView($id)
	{
		$this->render('view',array(
			'model'=>$this->loadModel($id),
		));
	}

	/**
	 * Creates a new model.
	 * If creation is successful, the browser will be redirected to the 'view' page.
	 */
    public function actionCreate()
    {
        $model = new LoanPersons;
        $this->performAjaxValidation($model);

        if (isset($_POST['LoanPersons'])) {
            $model->attributes = $_POST['LoanPersons'];
            $model->created_at = date('Y-m-d H:i:s');
            $model->created_by = Yii::app()->user->id;

            if ($model->validate()) {
                $model->save(false);
                echo CJSON::encode(['status' => 'success', 'id' => (int)$model->id, 'name' => $model->name]);
            } else {
                echo CActiveForm::validate($model);
            }
            Yii::app()->end();
        }

        $this->render('admin', ['model' => $model]);
    }


    /**
	 * Updates a particular model.
	 * If update is successful, the browser will be redirected to the 'view' page.
	 * @param integer $id the ID of the model to be updated
	 */
    public function actionUpdate($id)
    {
        $model = $this->loadModel($id);
        $this->performAjaxValidation($model);

        if (isset($_POST['LoanPersons'])) {
            $model->attributes = $_POST['LoanPersons'];
            if ($model->save()) {
                echo CJSON::encode([
                    'status' => 'success',
                    'content' => '<div class="alert alert-success">Updated successfully</div>',
                ]);
            } else {
                echo CJSON::encode([
                    'status' => 'failure',
                    'content' => $this->renderPartial('_form2', ['model'=>$model], true, true),
                ]);
            }
            Yii::app()->end();
        }

        echo CJSON::encode([
            'status' => 'failure',
            'content' => $this->renderPartial('_form2', ['model'=>$model], true, true),
        ]);
        Yii::app()->end();
    }

	/**
	 * Deletes a particular model.
	 * If deletion is successful, the browser will be redirected to the 'admin' page.
	 * @param integer $id the ID of the model to be deleted
	 */
    public function actionDelete($id)
    {
        if (Yii::app()->request->isPostRequest) {
            LoanBook::requireDeletePassword();
            $this->loadModel($id)->delete();
            if (!isset($_GET['ajax'])) {
                $this->redirect(['admin']);
            }
        } else {
            throw new CHttpException(400);
        }
    }

    /**
     * Moves a person's entire history to another person.
     *
     * Same book: every transaction is reassigned to the target person; the
     * source is left empty, marked Inactive, and its note records where the
     * history went.
     *
     * Other book (e.g. Loan -> SR Loan): the transactions are copied into the
     * other book's table for an existing person there, or for a new copy of
     * the person, and then the transactions AND the person are deleted from
     * this book, so nothing is left behind here.
     *
     * Runs inside the update dialog. A POST with action=move performs the
     * move; any other request (re)renders the form, e.g. after switching the
     * destination book. Both answer in JSON.
     */
    public function actionMove($id)
    {
        $source = $this->loadModel($id);
        $here   = LoanBook::id();
        $error  = null;

        // Books the user may move into: this one, plus any other book where
        // they may record transactions.
        $books = array();
        foreach (LoanBook::ids() as $b) {
            if ($b === $here || LoanBook::canIn($b, 'LoanTransactions', 'Create')) {
                $books[$b] = LoanBook::of($b, 'label');
            }
        }
        $book  = isset($_POST['move_book'], $books[$_POST['move_book']]) ? $_POST['move_book'] : $here;
        $cross = $book !== $here;
        $canCreateThere = LoanBook::canIn($book, 'LoanPersons', 'Create');

        $personsThere = LoanBook::of($book, 'persons');
        $txHere       = LoanBook::of($here, 'transactions');
        $txThere      = LoanBook::of($book, 'transactions');
        $db           = Yii::app()->db;

        if (Yii::app()->request->isPostRequest && isset($_POST['action']) && $_POST['action'] === 'move') {
            $to     = isset($_POST['move_to']) ? (string)$_POST['move_to'] : '';
            $isNew  = $cross && $to === 'new' && $canCreateThere;
            $target = null;
            if (!$isNew && (int)$to > 0) {
                $target = $db->createCommand("SELECT id, name, note FROM {$personsThere} WHERE id = :id")
                    ->queryRow(true, array(':id' => (int)$to));
            }

            if (!$isNew && !$target) {
                $error = 'Select the person to move to.';
            } elseif (!$cross && (int)$target['id'] === (int)$source->id) {
                $error = 'Cannot move a person to themselves.';
            } elseif (!$cross && !$db->createCommand("SELECT 1 FROM {$txHere} WHERE person_id = :pid LIMIT 1")->queryScalar(array(':pid' => $source->id))) {
                $error = 'This person has no transactions, so there is nothing to move.';
            } elseif (empty($_POST['move_confirm'])) {
                $error = 'Tick the confirmation box to continue.';
            } else {
                $trx = $db->beginTransaction();
                try {
                    $balance = number_format((float)$source->getBalance(), 2);
                    $who     = Yii::app()->user->name;
                    $stamp   = date('Y-m-d H:i');

                    if (!$cross) {
                        $moved = $db->createCommand()->update(
                            $txHere,
                            array('person_id' => $target['id']),
                            'person_id = :src',
                            array(':src' => $source->id)
                        );
                        $source->note = trim((string)$source->note . "\n" . sprintf(
                            '[%s] %d transaction(s), balance %s, moved to "%s" (#%d) by %s.',
                            $stamp, $moved, $balance, $target['name'], $target['id'], $who
                        ));
                        $source->status = 0;
                        if (!$source->save(false)) {
                            throw new CException('Could not update the source person.');
                        }
                    } else {
                        if ($isNew) {
                            $db->createCommand()->insert($personsThere, array(
                                'name'       => $source->name,
                                'phone'      => $source->phone,
                                'email'      => $source->email,
                                'address'    => $source->address,
                                'note'       => $source->note,
                                'status'     => 1,
                                'created_at' => date('Y-m-d H:i:s'),
                                'created_by' => Yii::app()->user->id,
                            ));
                            $target = array('id' => (int)$db->getLastInsertID(), 'name' => $source->name, 'note' => $source->note);
                        }

                        $moved = $db->createCommand(
                            "INSERT INTO {$txThere} (person_id, transaction_type, amount, transaction_date, note, created_at, created_by)
                             SELECT :tid, transaction_type, amount, transaction_date, note, created_at, created_by
                             FROM {$txHere} WHERE person_id = :src ORDER BY id"
                        )->execute(array(':tid' => $target['id'], ':src' => $source->id));

                        $db->createCommand()->update($personsThere, array(
                            'note' => trim((string)$target['note'] . "\n" . sprintf(
                                '[%s] %d transaction(s), balance %s, moved in from %s person "%s" by %s.',
                                $stamp, $moved, $balance, LoanBook::label(), $source->name, $who
                            )),
                        ), 'id = :id', array(':id' => $target['id']));

                        $db->createCommand()->delete($txHere, 'person_id = :src', array(':src' => $source->id));
                        $db->createCommand()->delete(LoanBook::personsTable(), 'id = :src', array(':src' => $source->id));
                    }

                    $trx->commit();
                } catch (Exception $e) {
                    $trx->rollback();
                    Yii::log('Loan person move failed: ' . $e->getMessage(), CLogger::LEVEL_ERROR);
                    $error = 'Move failed, nothing was changed. Please try again.';
                }

                if ($error === null) {
                    $msg = 'Moved ' . (int)$moved . ' transaction(s) from <b>' . CHtml::encode($source->name)
                        . '</b> to <b>' . CHtml::encode($target['name']) . '</b>';
                    $msg .= $cross
                        ? ' in ' . CHtml::encode(LoanBook::of($book, 'label')) . '. ' . CHtml::encode($source->name)
                            . ' was removed from ' . CHtml::encode(LoanBook::label()) . '.'
                        : '.';
                    echo CJSON::encode(array(
                        'status'  => 'success',
                        'content' => '<div class="alert alert-success">' . $msg . '</div>',
                    ));
                    Yii::app()->end();
                }
            }
        }

        $txCount = (int)$db->createCommand("SELECT COUNT(*) FROM {$txHere} WHERE person_id = :pid")
            ->queryScalar(array(':pid' => $source->id));

        $sql = "SELECT id, name, status FROM {$personsThere}" . ($cross ? '' : ' WHERE id <> :id')
            . ' ORDER BY status DESC, name ASC';
        $others = $db->createCommand($sql)->queryAll(true, $cross ? array() : array(':id' => $source->id));

        echo CJSON::encode(array(
            'status'  => 'failure',
            'content' => $this->renderPartial('_move', array(
                'source'    => $source,
                'others'    => $others,
                'txCount'   => $txCount,
                'balance'   => $source->getBalance(),
                'error'     => $error,
                'books'     => $books,
                'book'      => $book,
                'cross'     => $cross,
                // quick add creates in this book, so only offer it for same-book moves
                'canAdd'    => !$cross && LoanBook::can('LoanPersons', 'Create'),
                'canNewThere' => $cross && $canCreateThere,
                'selected'  => !empty($_POST['move_to']) ? (string)$_POST['move_to'] : ($cross && $canCreateThere ? 'new' : ''),
            ), true, true),
        ));
        Yii::app()->end();
    }

	/**
	 * Manages all models.
	 */
	public function actionAdmin()
	{
		$model=new LoanPersons('search');
		$model->unsetAttributes();  // clear any default values
		if(isset($_GET['LoanPersons']))
			$model->attributes=$_GET['LoanPersons'];

		$this->render('admin',array(
			'model'=>$model,
		));
	}

	/**
	 * Returns the data model based on the primary key given in the GET variable.
	 * If the data model is not found, an HTTP exception will be raised.
	 * @param integer $id the ID of the model to be loaded
	 * @return LoanPersons the loaded model
	 * @throws CHttpException
	 */
	public function loadModel($id)
	{
		$model=LoanPersons::model()->findByPk($id);
		if($model===null)
			throw new CHttpException(404,'The requested page does not exist.');
		return $model;
	}

	/**
	 * Performs the AJAX validation.
	 * @param LoanPersons $model the model to be validated
	 */
	protected function performAjaxValidation($model)
	{
		if(isset($_POST['ajax']) && $_POST['ajax']==='loan-persons-form')
		{
			echo CActiveForm::validate($model);
			Yii::app()->end();
		}
	}
}
