import axios from "./adminApi";

const headers = () => ({ "X-WP-Nonce": servvData.nonce });

export const getEvent = async (postId, occurrenceId = null) => {
  const response = await axios.get(`/wp-json/servv-plugin/v1/event/${postId}`, {
    params: occurrenceId ? { occurrence_id: occurrenceId } : {},
    headers: headers(),
  });
  return response.data;
};

export const createEvent = async (location, data) => {
  const response = await axios.post(
    `/wp-json/servv-plugin/v1/events/${location}`,
    data,
    { headers: headers() },
  );
  return response.data;
};

// Asks the API for a description and tags, and for a cover image when
// withImage is set. A non-empty existing_description switches the API to
// rewrite mode, so callers leave it out when they want a fresh description.
export const generateEventData = async (data, { withImage = false } = {}) => {
  const response = await axios.post(
    `/wp-json/servv-plugin/v1/event/data/generate${
      withImage ? "?with_image=1" : ""
    }`,
    data,
    { headers: headers() },
  );
  return response.data;
};

export const updateEvent = async (postId, data, occurrenceId = null) => {
  let url = `/wp-json/servv-plugin/v1/event/${postId}`;
  if (occurrenceId) url += `?occurrence_id=${occurrenceId}`;
  const response = await axios.patch(url, data, { headers: headers() });
  return response.data;
};

export const getFeaturedImage = async (postId, signal = null) => {
  const WP_API_BASE = `/wp-json/wp/v2/posts`;
  const res = await fetch(`${WP_API_BASE}/${postId}?_embed`, {
    signal,
    credentials: "same-origin",
    headers: headers(),
  });
  if (!res.ok) throw new Error("Failed to fetch post");
  const post = await res.json();
  return post?._embedded?.["wp:featuredmedia"]?.[0]?.source_url || null;
};

// Opens the public post an event is published as. The events endpoint only
// knows the post id, so the permalink has to come from WordPress itself.
export const openEventPost = (postId) => {
  if (!postId) return;

  fetch(`/wp-json/wp/v2/posts/${postId}`)
    .then((res) => res.json())
    .then((post) => {
      if (post?.link) open(post.link, "_blank");
    })
    .catch((e) => console.log(e));
};

// One event can appear as its series and as a single occurrence, so neither id
// alone identifies a row.
export const eventKey = (event) => `${event.id}${event.occurrence_id || ""}`;

// The shape Dashboard's handleOpenEvent expects. Kept in one place so every
// view — cards, rows, rail — navigates identically.
export const eventRoutePayload = (event, { registrants = false } = {}) => ({
  id: event.post_id,
  occurrence_id: event.occurrence_id,
  provider: event.provider || (String(event.type).toLowerCase() === "zoom" ? "zoom" : "offline"),
  ...(registrants ? { registrants_view: true } : {}),
});

// Registrants are held by the occurrence, never by the series: a recurring
// event's row stands for every date at once, so there is no one list to open —
// only the rows inside its occurrences view have one. The mapper reads the same
// "Recurring" type for a series and for its occurrences, so what tells them
// apart is the occurrence_id (null on a series row, by design).
export const hasRegistrantList = (event) =>
  event.recurrence !== "Recurring" || Boolean(event.occurrence_id);

export const eventAdminPath = (selected, fallbackProvider = "offline") => {
  const provider = selected.provider || selected.type || fallbackProvider;
  const pathType = String(provider).toLowerCase() === "zoom" ? "zoom" : "offline";
  const query = new URLSearchParams();
  if (selected.occurrence_id != null && selected.occurrence_id !== "") query.set("occurrence_id", selected.occurrence_id);
  return `/events/${pathType}/${selected.id}${selected.registrants_view ? "/registrants" : ""}${query.size ? `?${query}` : ""}`;
};

// An event the shop hosts on its own link is created through the offline
// route, so its row type says "Event" while the event is in fact online.
export const isOnlineEvent = (event) =>
  event.type === "Zoom" || Boolean(event.hasOwnMeetingLink);

export const eventFormatLabel = (event) =>
  event.isHybrid ? "Hybrid" : isOnlineEvent(event) ? "Online" : "In-person";
