<?php

namespace RonasIT\Chat\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use RonasIT\Chat\Contracts\Requests\CreateMessageRequestContract;
use RonasIT\Chat\Contracts\Requests\PinMessageRequestContract;
use RonasIT\Chat\Contracts\Requests\ReactMessageRequestContract;
use RonasIT\Chat\Contracts\Requests\ReadMessagesRequestContract;
use RonasIT\Chat\Contracts\Requests\SearchMessagesRequestContract;
use RonasIT\Chat\Contracts\Requests\UnpinMessageRequestContract;
use RonasIT\Chat\Contracts\Requests\UnreactMessageRequestContract;
use RonasIT\Chat\Contracts\Resources\MessageResourceContract;
use RonasIT\Chat\Contracts\Services\MessageServiceContract;
use RonasIT\Chat\Http\Actions\Message\SearchAction;
use RonasIT\Chat\Http\Resources\MessagesCollectionResource;

class MessageController extends Controller
{
    public function create(CreateMessageRequestContract $request, MessageServiceContract $service): MessageResourceContract
    {
        $result = $service->create($request->onlyValidated());

        return app(MessageResourceContract::class, ['resource' => $result]);
    }

    public function search(SearchMessagesRequestContract $request, SearchAction $action): MessagesCollectionResource
    {
        $result = $action->execute($request->onlyValidated());

        return MessagesCollectionResource::make($result);
    }

    public function readUpTo(ReadMessagesRequestContract $request, MessageServiceContract $service, int $toID): Response
    {
        $service->read($toID);

        return response()->noContent();
    }

    public function pin(PinMessageRequestContract $request, MessageServiceContract $service, int $id): Response
    {
        $service->pin($id);

        return response()->noContent();
    }

    public function unpin(UnpinMessageRequestContract $request, MessageServiceContract $service, int $id): Response
    {
        $service->unpin($id);

        return response()->noContent();
    }

    public function react(ReactMessageRequestContract $request, MessageServiceContract $service, int $id): Response
    {
        $service->react($id, $request->validated('emoji'));

        return response()->noContent();
    }

    public function unreact(UnreactMessageRequestContract $request, MessageServiceContract $service, int $id): Response
    {
        $service->unreact($id);

        return response()->noContent();
    }
}
