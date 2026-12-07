import { configureStore, createSlice } from '@reduxjs/toolkit';

const authSlice = createSlice({
  name: 'auth', initialState: { checked: false, authenticated: false, csrfToken: '' },
  reducers: {
    setSession: (state, action) => { Object.assign(state, { checked: true, ...action.payload }); window.__SURVEY_CSRF__ = action.payload.csrfToken || ''; },
    clearSession: (state) => { state.checked = true; state.authenticated = false; state.csrfToken = ''; window.__SURVEY_CSRF__ = ''; }
  }
});

const questionnaireSlice = createSlice({
  name: 'questionnaire',
  initialState: { survey: null, answers: {}, comments: {}, sectionIndex: 0, presentationSeed: '', mode: null, draftKey: '', loaded: false },
  reducers: {
    start: (state, action) => Object.assign(state, { ...action.payload, loaded: true }),
    answer: (state, action) => { state.answers[action.payload.id] = action.payload.value; },
    comment: (state, action) => { state.comments[action.payload.id] = action.payload.value; },
    setSection: (state, action) => { state.sectionIndex = action.payload; },
    reset: () => ({ survey: null, answers: {}, comments: {}, sectionIndex: 0, presentationSeed: '', mode: null, draftKey: '', loaded: false })
  }
});

export const { setSession, clearSession } = authSlice.actions;
export const questionnaireActions = questionnaireSlice.actions;
export const store = configureStore({ reducer: { auth: authSlice.reducer, questionnaire: questionnaireSlice.reducer } });
